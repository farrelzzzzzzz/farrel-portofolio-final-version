<script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js" integrity="sha384-/1qUCSGwTur9vjf/z9lmu/eCUYbpOTgSjmpbMQZ1/CtX2v/WcAIKqRv+U1DUCG6e" crossorigin="anonymous"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            if (!window.pdfjsLib) return;
            pdfjsLib.GlobalWorkerOptions.workerSrc = '{{ asset('assets/pdfjs/pdf.worker.min.js') }}';

            const renderPdf = async function(canvas) {
                const pdfUrl = canvas.getAttribute('data-pdf');
                if (!pdfUrl) return;
                try {
                    const loadingTask = pdfjsLib.getDocument({
                        url: pdfUrl,
                        cMapUrl: 'https://cdn.jsdelivr.net/npm/pdfjs-dist@3.11.174/cmaps/',
                        cMapPacked: true,
                        withCredentials: false
                    });
                    const pdf = await loadingTask.promise;
                    const page = await pdf.getPage(1);

                    const parent = canvas.parentElement;
                    const targetWidth = parent.clientWidth || 280;
                    const targetHeight = parent.clientHeight || 180;

                    const unscaledViewport = page.getViewport({ scale: 1 });
                    const scaleX = targetWidth / unscaledViewport.width;
                    const scaleY = targetHeight / unscaledViewport.height;
                    const scale = Math.min(scaleX, scaleY);

                    const scaledViewport = page.getViewport({ scale: scale });

                    canvas.width = scaledViewport.width;
                    canvas.height = scaledViewport.height;
                    canvas.style.width = scaledViewport.width + 'px';
                    canvas.style.height = scaledViewport.height + 'px';

                    const context = canvas.getContext('2d');
                    await page.render({ canvasContext: context, viewport: scaledViewport }).promise;
                } catch (err) {
                    console.error('Admin PDF render error:', err);
                }
            };

            const canvases = document.querySelectorAll('.cert-pdf-canvas');
            if (!('IntersectionObserver' in window)) return canvases.forEach(renderPdf);
            const io = new IntersectionObserver(list => list.forEach(e => {
                if (!e.isIntersecting) return;
                io.unobserve(e.target);
                renderPdf(e.target);
            }), { rootMargin: '200px' });
            canvases.forEach(c => io.observe(c));
        });
    </script>