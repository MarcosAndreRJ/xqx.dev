{{-- Instaladores do produto. Espera $product (incluido pelo formulario de edicao). --}}
@php
    $platformLabels = ['windows' => 'Windows', 'android' => 'Android', 'linux' => 'Linux', 'macos' => 'macOS'];
    $downloads = $product->exists
        ? $product->downloads()->orderBy('platform')->orderByDesc('id')->get()
        : collect();
    $acceptList = '.'.implode(',.', \App\Http\Controllers\Admin\DownloadController::EXTENSIONS);
@endphp

<section class="card" id="instaladores">
    <div class="card-head">
        <div>
            <h2>Instaladores <span class="count-pill">{{ $downloads->count() }}</span></h2>
            <p class="card-sub">Um arquivo por plataforma e versão. Os downloads são contados a cada envio.</p>
        </div>
    </div>

    @if (! $product->exists)
        <div class="alert alert-info" role="note">
            <span class="alert-icon" aria-hidden="true">i</span>
            <div class="alert-body"><p>Salve o produto antes de enviar instaladores.</p></div>
        </div>
    @else
        @if ($downloads->isEmpty())
            <div class="empty">
                <p>Nenhum instalador enviado ainda.</p>
            </div>
        @else
            <div class="dl-list">
                @foreach ($downloads as $download)
                    <article class="dl-item">
                        <div class="dl-head">
                            <span class="platform platform-{{ $download->platform }}">{{ $platformLabels[$download->platform] ?? $download->platform }}</span>
                            @if ($download->version)
                                <span class="mono">v{{ $download->version }}</span>
                            @endif
                            <span class="dl-name">{{ $download->original_name }}</span>
                        </div>

                        <div class="dl-meta">
                            <span>Tamanho: {{ $download->size_human }}</span>
                            <span>{{ $download->downloads_count }} download(s)</span>
                        </div>

                        <form method="POST"
                              action="{{ route('admin.products.downloads.update', ['product' => $product->id, 'download' => $download->id]) }}"
                              class="dl-edit">
                            @csrf
                            @method('PATCH')

                            <label class="mini mini-platform">
                                <span>Plataforma</span>
                                <select name="platform">
                                    @foreach (\App\Models\ProductDownload::PLATFORMS as $platform)
                                        <option value="{{ $platform }}" @selected($download->platform === $platform)>
                                            {{ $platformLabels[$platform] ?? $platform }}
                                        </option>
                                    @endforeach
                                </select>
                            </label>

                            <label class="mini mini-version">
                                <span>Versão</span>
                                <input type="text" name="version" value="{{ $download->version }}" maxlength="30"
                                       pattern="[0-9A-Za-z._+\-]+" placeholder="1.2.0">
                            </label>

                            <div class="actions">
                                <button type="submit" class="btn btn-secondary btn-sm">Salvar</button>
                                <button type="submit" form="dl-delete-{{ $download->id }}" class="btn btn-danger btn-sm">Excluir instalador</button>
                            </div>
                        </form>

                        {{-- Formulario separado (ligado pelo atributo form) para nao aninhar forms. --}}
                        <form id="dl-delete-{{ $download->id }}" method="POST" hidden
                              action="{{ route('admin.products.downloads.destroy', ['product' => $product->id, 'download' => $download->id]) }}"
                              onsubmit="return confirm('Remover este instalador? O arquivo será apagado do servidor.');">
                            @csrf
                            @method('DELETE')
                        </form>
                    </article>
                @endforeach
            </div>
        @endif

        <div class="subsection">
            <h3 class="sub-title">Enviar novo instalador</h3>
            <p class="card-sub">Envio em partes de 8 MB. Arquivos de até 4 GB.</p>

            <form id="download-upload"
                  class="form"
                  enctype="multipart/form-data"
                  data-chunk-url="{{ route('admin.products.downloads.chunk', ['product' => $product->id]) }}"
                  data-finish-url="{{ route('admin.products.downloads.finish', ['product' => $product->id]) }}"
                  data-token="{{ csrf_token() }}">

                <div class="grid">
                    <div class="field col-3">
                        <label for="dl-platform" class="label">Plataforma</label>
                        <select id="dl-platform" name="platform" required>
                            @foreach (\App\Models\ProductDownload::PLATFORMS as $platform)
                                <option value="{{ $platform }}">{{ $platformLabels[$platform] ?? $platform }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="field col-3">
                        <label for="dl-version" class="label">Versão <span class="label-opt">(opcional)</span></label>
                        <input type="text" id="dl-version" name="version" maxlength="30" pattern="[0-9A-Za-z._+\-]+" placeholder="1.2.0">
                    </div>

                    <label class="dropzone col-6" for="dl-file">
                        <span class="dropzone-icon" aria-hidden="true">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 16V4m0 0L7.5 8.5M12 4l4.5 4.5"/><path d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2"/></svg>
                        </span>
                        <span class="dropzone-title">Arraste ou clique para escolher o arquivo</span>
                        <span class="hint">{{ implode(', ', \App\Http\Controllers\Admin\DownloadController::EXTENSIONS) }}</span>
                        <span class="dropzone-file" aria-live="polite"></span>
                        <input type="file" id="dl-file" name="file" accept="{{ $acceptList }}" required>
                    </label>
                </div>

                <div class="progress-wrap">
                    <progress id="dl-progress" class="progress" max="100" value="0" hidden></progress>
                    <div class="progress-meta" id="dl-meta" hidden>
                        <span><strong id="dl-percent">0%</strong> concluído</span>
                        <span id="dl-bytes">0 MB de 0 MB</span>
                    </div>
                    <p id="dl-status" class="status-line" role="status" aria-live="polite"></p>
                </div>

                <div class="card-foot">
                    <button type="submit" class="btn btn-primary">Enviar instalador</button>
                </div>
            </form>

            <script src="{{ asset('assets/admin/uploader.js') }}" defer></script>
        </div>
    @endif
</section>
