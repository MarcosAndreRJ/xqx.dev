{{-- Instaladores do produto. Espera $product (incluido pelo formulario de edicao). --}}
@php
    $platformLabels = ['windows' => 'Windows', 'android' => 'Android', 'linux' => 'Linux', 'macos' => 'macOS'];
    $downloads = $product->exists
        ? $product->downloads()->orderBy('platform')->orderByDesc('id')->get()
        : collect();
    $acceptList = '.'.implode(',.', \App\Http\Controllers\Admin\DownloadController::EXTENSIONS);
@endphp

<section class="panel" id="instaladores">
    <h2>Instaladores</h2>

    @if (! $product->exists)
        <p class="muted">Salve o produto antes de enviar instaladores.</p>
    @else
        @if ($downloads->isEmpty())
            <p class="muted">Nenhum instalador enviado.</p>
        @else
            <ul class="download-list">
                @foreach ($downloads as $download)
                    <li>
                        <p>
                            <strong>{{ $platformLabels[$download->platform] ?? $download->platform }}</strong>
                            @if ($download->version) &middot; v{{ $download->version }} @endif
                            &middot; {{ $download->original_name }}
                            &middot; {{ $download->size_human }}
                            &middot; {{ $download->downloads_count }} download(s)
                        </p>

                        <form method="POST"
                              action="{{ route('admin.products.downloads.update', ['product' => $product->id, 'download' => $download->id]) }}">
                            @csrf
                            @method('PATCH')
                            <label>
                                <span class="muted">Plataforma</span>
                                <select name="platform">
                                    @foreach (\App\Models\ProductDownload::PLATFORMS as $platform)
                                        <option value="{{ $platform }}" @selected($download->platform === $platform)>
                                            {{ $platformLabels[$platform] ?? $platform }}
                                        </option>
                                    @endforeach
                                </select>
                            </label>
                            <label>
                                <span class="muted">Versão</span>
                                <input type="text" name="version" value="{{ $download->version }}" maxlength="30">
                            </label>
                            <button type="submit" class="btn">Salvar</button>
                        </form>

                        <form method="POST"
                              action="{{ route('admin.products.downloads.destroy', ['product' => $product->id, 'download' => $download->id]) }}"
                              onsubmit="return confirm('Remover este instalador? O arquivo será apagado do servidor.');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="nav-link-button">Excluir instalador</button>
                        </form>
                    </li>
                @endforeach
            </ul>
        @endif

        <h3>Enviar novo instalador</h3>
        <form id="download-upload"
              class="form"
              enctype="multipart/form-data"
              data-chunk-url="{{ route('admin.products.downloads.chunk', ['product' => $product->id]) }}"
              data-finish-url="{{ route('admin.products.downloads.finish', ['product' => $product->id]) }}"
              data-token="{{ csrf_token() }}">
            <div class="field">
                <label for="dl-platform">Plataforma</label>
                <select id="dl-platform" name="platform" required>
                    @foreach (\App\Models\ProductDownload::PLATFORMS as $platform)
                        <option value="{{ $platform }}">{{ $platformLabels[$platform] ?? $platform }}</option>
                    @endforeach
                </select>
            </div>

            <div class="field">
                <label for="dl-version">Versão (opcional)</label>
                <input type="text" id="dl-version" name="version" maxlength="30" pattern="[0-9A-Za-z._+\-]+" placeholder="1.2.0">
            </div>

            <div class="field">
                <label for="dl-file">Arquivo</label>
                <input type="file" id="dl-file" name="file" accept="{{ $acceptList }}" required>
                <span class="muted">Até 4 GB. Envio em partes de 8 MB.</span>
            </div>

            <progress id="dl-progress" max="100" value="0" hidden></progress>
            <p id="dl-status" class="muted" role="status" aria-live="polite"></p>

            <button type="submit" class="btn btn-primary">Enviar instalador</button>
        </form>

        <script src="{{ asset('assets/admin/uploader.js') }}" defer></script>
    @endif
</section>
