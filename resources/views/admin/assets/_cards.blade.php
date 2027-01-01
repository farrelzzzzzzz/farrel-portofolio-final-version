<!-- Projects Loop -->
                @foreach($projects as $proj)
                    @php
                        $typeKey = \App\Http\Controllers\ProjectController::filterKey($proj->category);
                        $badgeText = ['3d' => '3D Model', 'image' => 'Image', 'video' => 'Video', 'figma' => 'Figma', 'canva' => 'Canva', 'website' => 'Web'][$typeKey] ?? $proj->category;
                        $badgeText .= $proj->status === 'Draft' ? ' · Draft' : '';
                    @endphp
                    <div class="asset-card" data-type="{{ $typeKey }}" data-status="{{ $proj->status }}" data-q="{{ $proj->title }} {{ $proj->short_description }}">
                        @if($proj->thumbnail)
                            <img loading="lazy" decoding="async" src="{{ $proj->thumbnail }}" class="asset-thumb" alt="{{ $proj->title }}">
                        @else
                            <div class="asset-thumb" style="display:flex;align-items:center;justify-content:center;color:#52525b;font-size:0.75rem;background:var(--t-bg-13131a,#13131a);">No thumbnail</div>
                        @endif
                        <div class="asset-body">
                            <div>
                                <div class="asset-meta">
                                    <span class="asset-badge">{{ $badgeText }}</span>
                                    <span class="asset-date">{{ $proj->created_at->format('M d, Y') }}</span>
                                </div>
                                <h3 class="asset-title">{{ $proj->title }}</h3>
                            </div>
                            <div class="asset-actions">
                                <a href="{{ route('project.show', $proj->slug) }}" target="_blank" class="btn-action">View</a>
                                <a href="{{ route('admin.projects.edit', $proj) }}" class="btn-action">Edit</a>
                                <form action="{{ route('admin.projects.destroy', $proj) }}" method="POST" onsubmit="return confirm('Delete this project?');" style="flex: 1; display: flex;">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-action btn-delete" style="width: 100%;">Delete</button>
                                </form>
                            </div>
                        </div>
                    </div>
                @endforeach

                <!-- Magazines Loop -->
                @foreach($magazines as $mag)
                    <div class="asset-card" data-type="magazine" data-q="{{ $mag->title }} {{ $mag->description }}">
                        @if($mag->cover_image_path)
                            <img loading="lazy" decoding="async" src="{{ preg_match('#^https?://#i', $mag->cover_image_path) ? $mag->cover_image_path : asset('storage/' . ltrim($mag->cover_image_path, '/')) }}" class="asset-thumb" alt="{{ $mag->title }}">
                        @else
                            <div class="asset-thumb" style="display:flex;align-items:center;justify-content:center;color:#52525b;font-size:0.75rem;background:var(--t-bg-13131a,#13131a);">No cover</div>
                        @endif
                        <div class="asset-body">
                            <div>
                                <div class="asset-meta">
                                    <span class="asset-badge">Magazine</span>
                                    <span class="asset-date">{{ $mag->created_at->format('M d, Y') }}</span>
                                </div>
                                <h3 class="asset-title">{{ $mag->title }}</h3>
                            </div>
                            <div class="asset-actions">
                                <a href="{{ route('magazine.show', $mag->id) }}" target="_blank" class="btn-action">View</a>
                                <a href="{{ route('admin.magazines.edit', $mag) }}" class="btn-action">Edit</a>
                                <form action="{{ route('admin.magazines.destroy', $mag->id) }}" method="POST" onsubmit="return confirm('Delete this magazine?');" style="flex: 1; display: flex;">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-action btn-delete" style="width: 100%;">Delete</button>
                                </form>
                            </div>
                        </div>
                    </div>
                @endforeach

                @foreach($websites as $site)
                    <div class="asset-card" data-type="website" data-status="{{ $site->is_published ? 'Published' : 'Draft' }}" data-q="{{ $site->title }} {{ $site->url }}">
                        @include('showcase._preview', ['site' => $site])
                        <div class="asset-body">
                            <div>
                                <div class="asset-meta">
                                    <span class="asset-badge">Website · {{ $site->is_published ? 'Published' : 'Draft' }}</span>
                                    <span class="asset-date">{{ $site->created_at->format('M d, Y') }}</span>
                                </div>
                                <h3 class="asset-title">{{ $site->title }}</h3>
                            </div>
                            <div class="asset-actions">
                                <a href="{{ $site->url }}" target="_blank" rel="noopener noreferrer" class="btn-action">Visit Website</a>
                                <a href="{{ route('admin.showcase.index', ['edit' => $site->id]) }}#form" class="btn-action">Edit</a>
                                <form action="{{ route('admin.showcase.toggle', $site) }}" method="POST" style="flex: 1; display: flex;">
                                    @csrf @method('PATCH')
                                    <button type="submit" class="btn-action" style="width: 100%;">{{ $site->is_published ? 'Jadikan Draft' : 'Publish' }}</button>
                                </form>
                                <form action="{{ route('admin.showcase.destroy', $site) }}" method="POST" onsubmit="return confirm('Hapus website ini?');" style="flex: 1; display: flex;">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn-action btn-delete" style="width: 100%;">Delete</button>
                                </form>
                            </div>
                        </div>
                    </div>
                @endforeach

                <!-- Certificates Loop -->
                @foreach($certificates as $cert)
                    <div class="asset-card" data-type="certificate" data-q="{{ $cert->title }} {{ $cert->issuer }}">
                        @if($cert->image)
                            <img loading="lazy" decoding="async" src="{{ $cert->image }}" class="asset-thumb" alt="{{ $cert->title }}">
                        @elseif($cert->pdf_file || isset($cert->pdf_path))
                            <div class="asset-thumb relative bg-obsidian flex items-center justify-center overflow-hidden">
                                <canvas class="cert-pdf-canvas w-full h-full object-contain" data-pdf="{{ asset('storage/' . ($cert->pdf_file ?? $cert->pdf_path)) }}"></canvas>
                            </div>
                        @else
                            <div class="asset-thumb" style="display:flex;align-items:center;justify-content:center;color:#52525b;font-size:0.75rem;background:var(--t-bg-13131a,#13131a);">No image</div>
                        @endif
                        <div class="asset-body">
                            <div>
                                <div class="asset-meta">
                                    <span class="asset-badge">Certificate</span>
                                    <span class="asset-date">{{ $cert->created_at->format('M d, Y') }}</span>
                                </div>
                                <h3 class="asset-title">{{ $cert->title }}</h3>
                            </div>
                            <div class="asset-actions">
                                @if($cert->credential_url)
                                    <a href="{{ $cert->credential_url }}" target="_blank" class="btn-action">Verify</a>
                                @endif
                                <a href="{{ route('admin.certificates.edit', $cert) }}" class="btn-action">Edit</a>
                                <form action="{{ route('admin.certificates.destroy', $cert) }}" method="POST" onsubmit="return confirm('Delete this certificate?');" style="flex: 1; display: flex;">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-action btn-delete" style="width: 100%;">Delete</button>
                                </form>
                            </div>
                        </div>
                    </div>
                @endforeach