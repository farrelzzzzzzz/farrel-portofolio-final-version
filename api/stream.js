// Streaming file Google Drive tanpa batas respons 4,5 MB. Hanya menerima URL bertanda tangan dari Laravel.
const crypto = require('crypto');
const { Readable, pipeline } = require('stream');

const CHUNK = 8 * 1048576; // Range video dipotong agar tiap permintaan selesai cepat
let cached = { token: null, until: 0 };

async function accessToken() {
    if (Date.now() < cached.until) return cached.token;
    const res = await fetch('https://oauth2.googleapis.com/token', {
        method: 'POST',
        body: new URLSearchParams({
            client_id: process.env.GOOGLE_DRIVE_CLIENT_ID,
            client_secret: process.env.GOOGLE_DRIVE_CLIENT_SECRET,
            refresh_token: process.env.GOOGLE_DRIVE_REFRESH_TOKEN,
            grant_type: 'refresh_token',
        }),
    });
    if (!res.ok) throw new Error('token ' + res.status);
    cached = { token: (await res.json()).access_token, until: Date.now() + 3000000 };
    return cached.token;
}

function verify(q, key, now = Date.now()) {
    const data = ['id', 'exp', 'dl', 'name', 'type'].map(k => q.get(k) ?? '').join('\n');
    const expected = crypto.createHmac('sha256', key).update(data).digest('hex');
    const given = q.get('sig') ?? '';
    return Boolean(key) && given.length === expected.length
        && crypto.timingSafeEqual(Buffer.from(given), Buffer.from(expected))
        && Number(q.get('exp')) * 1000 > now
        && /^[\w-]+$/.test(q.get('id') ?? '');
}

function clamp(range) {
    const m = /^bytes=(\d+)-(\d*)$/.exec(range || '');
    if (!m) return /^bytes=-\d+$/.test(range || '') ? range : null;
    const start = Number(m[1]);
    const end = Math.min(m[2] ? Number(m[2]) : Infinity, start + CHUNK - 1);
    return `bytes=${start}-${end}`;
}

module.exports = async (req, res) => {
    const q = new URL(req.url, 'http://x').searchParams;
    if (!['GET', 'HEAD'].includes(req.method) || !verify(q, process.env.APP_KEY)) {
        res.statusCode = 403;
        return res.end('Forbidden');
    }
    try {
        const range = clamp(req.headers.range);
        const source = await fetch(`https://www.googleapis.com/drive/v3/files/${q.get('id')}?alt=media`, {
            headers: { Authorization: 'Bearer ' + await accessToken(), ...(range ? { Range: range } : {}) },
        });
        if (!source.ok) {
            res.statusCode = source.status === 416 ? 416 : 502;
            return res.end('File tidak dapat diambil.');
        }
        res.statusCode = source.status;
        const name = q.get('name').replace(/[^\x20-\x7E]|["\\/%]/g, '-');
        res.setHeader('Content-Type', q.get('type'));
        res.setHeader('Content-Disposition', `${q.get('dl') === '1' ? 'attachment' : 'inline'}; filename="${name}"`);
        res.setHeader('Accept-Ranges', 'bytes');
        res.setHeader('Cache-Control', 'private, no-store');
        res.setHeader('X-Content-Type-Options', 'nosniff');
        for (const h of ['content-length', 'content-range']) {
            if (source.headers.get(h)) res.setHeader(h, source.headers.get(h));
        }
        if (req.method === 'HEAD') return res.end();
        pipeline(Readable.fromWeb(source.body), res, () => {});
    } catch (e) {
        console.error(e.message);
        res.statusCode = 502;
        res.end('File tidak dapat diambil.');
    }
};
Object.assign(module.exports, { verify, clamp });
