/*
 * Upload de instaladores em partes (8 MB). Sem dependencias.
 * Formulario: #download-upload com data-chunk-url, data-finish-url, data-token.
 * Campos: platform, version, file. Ao concluir, recarrega a pagina.
 */
(function () {
    'use strict';

    var CHUNK_SIZE = 8 * 1024 * 1024;
    var MAX_ATTEMPTS = 3;

    function newUploadId() {
        // Formato 8-4-4-4-12 com [0-9a-f]; funciona mesmo sem contexto seguro (crypto.randomUUID).
        var bytes = new Uint8Array(16);
        window.crypto.getRandomValues(bytes);
        var hex = Array.prototype.map.call(bytes, function (b) {
            return ('0' + b.toString(16)).slice(-2);
        }).join('');
        return hex.slice(0, 8) + '-' + hex.slice(8, 12) + '-' + hex.slice(12, 16) + '-' +
            hex.slice(16, 20) + '-' + hex.slice(20, 32);
    }

    // Envia um FormData via XHR, informando o progresso de bytes enviados.
    function post(url, token, body, onProgress) {
        return new Promise(function (resolve, reject) {
            var xhr = new XMLHttpRequest();
            xhr.open('POST', url);
            xhr.setRequestHeader('Accept', 'application/json');
            xhr.setRequestHeader('X-CSRF-TOKEN', token);

            xhr.upload.onprogress = function (event) {
                if (event.lengthComputable && onProgress) {
                    onProgress(event.loaded);
                }
            };
            xhr.onload = function () {
                if (xhr.status >= 200 && xhr.status < 300) {
                    resolve(xhr);
                    return;
                }
                var error = new Error(errorMessage(xhr));
                // Somente falhas transitorias (5xx ou sem resposta) valem nova tentativa.
                error.retryable = xhr.status === 0 || xhr.status >= 500;
                reject(error);
            };
            xhr.onerror = function () {
                var error = new Error('Falha de rede durante o envio.');
                error.retryable = true;
                reject(error);
            };
            xhr.send(body);
        });
    }

    function errorMessage(xhr) {
        try {
            var data = JSON.parse(xhr.responseText);
            if (data && data.message) {
                return data.message;
            }
        } catch (e) { /* resposta nao JSON */ }
        if (xhr.status === 413) {
            return 'Parte grande demais para o servidor.';
        }
        return 'Erro ' + xhr.status + ' ao enviar o arquivo.';
    }

    function postWithRetry(url, token, makeBody, onProgress) {
        var attempt = 0;

        function tryOnce() {
            attempt++;
            return post(url, token, makeBody(), onProgress).catch(function (error) {
                // Erros de validacao (422 etc.) nao adiantam repetir.
                if (attempt >= MAX_ATTEMPTS || !error.retryable) {
                    throw error;
                }
                return new Promise(function (resolve) {
                    setTimeout(resolve, 500 * attempt);
                }).then(tryOnce);
            });
        }

        return tryOnce();
    }

    function setup(form) {
        var fileInput = form.querySelector('input[type="file"]');
        var platformInput = form.querySelector('[name="platform"]');
        var versionInput = form.querySelector('[name="version"]');
        var progress = document.getElementById('dl-progress');
        var meta = document.getElementById('dl-meta');
        var percentLabel = document.getElementById('dl-percent');
        var bytesLabel = document.getElementById('dl-bytes');
        var status = document.getElementById('dl-status');
        var submit = form.querySelector('button[type="submit"]');
        var submitLabel = submit ? submit.textContent : '';
        var chunkUrl = form.getAttribute('data-chunk-url');
        var finishUrl = form.getAttribute('data-finish-url');
        var token = form.getAttribute('data-token');

        function say(text, isError) {
            if (status) {
                status.textContent = text;
                status.classList.toggle('is-error', !!isError);
            }
        }

        function formatMB(bytes) {
            return (bytes / (1024 * 1024)).toFixed(1).replace('.', ',') + ' MB';
        }

        // done e totalBytes em bytes; mostra barra, percentual e MB enviados.
        function showProgress(done, totalBytes) {
            var pct = totalBytes > 0 ? Math.min(100, (done / totalBytes) * 100) : 0;
            if (progress) {
                progress.hidden = false;
                progress.value = done >= totalBytes ? 100 : Math.min(99, Math.floor(pct));
            }
            if (meta) {
                meta.hidden = false;
            }
            if (percentLabel) {
                percentLabel.textContent = Math.floor(pct) + '%';
            }
            if (bytesLabel) {
                bytesLabel.textContent = formatMB(done) + ' de ' + formatMB(totalBytes);
            }
        }

        function lock(busy) {
            if (submit) {
                submit.disabled = busy;
                submit.textContent = busy ? 'Enviando...' : submitLabel;
            }
        }

        form.addEventListener('submit', function (event) {
            event.preventDefault();

            var file = fileInput && fileInput.files && fileInput.files[0];
            if (!file) {
                say('Escolha um arquivo.', true);
                return;
            }
            if (file.size === 0) {
                say('O arquivo está vazio.', true);
                return;
            }

            var uploadId = newUploadId();
            var total = Math.ceil(file.size / CHUNK_SIZE);
            var index = 0;

            lock(true);
            say('Enviando ' + file.name + '...');
            showProgress(0, file.size);

            function sendNext() {
                if (index >= total) {
                    return finish();
                }

                var current = index;
                var start = current * CHUNK_SIZE;
                var blob = file.slice(start, Math.min(start + CHUNK_SIZE, file.size));

                return postWithRetry(chunkUrl, token, function () {
                    var body = new FormData();
                    body.append('upload_id', uploadId);
                    body.append('index', String(current));
                    body.append('total', String(total));
                    body.append('filename', file.name);
                    body.append('chunk', blob, 'part.bin');
                    return body;
                }, function (loaded) {
                    showProgress(start + loaded, file.size);
                }).then(function () {
                    index++;
                    showProgress(Math.min(index * CHUNK_SIZE, file.size), file.size);
                    return sendNext();
                });
            }

            function finish() {
                say('Finalizando o arquivo no servidor...');

                var body = new FormData();
                body.append('upload_id', uploadId);
                body.append('platform', platformInput ? platformInput.value : '');
                body.append('version', versionInput ? versionInput.value : '');
                body.append('filename', file.name);

                return postWithRetry(finishUrl, token, function () {
                    return body;
                }, null).then(function () {
                    showProgress(file.size, file.size);
                    say('Instalador enviado. Atualizando a página...');
                    window.location.reload();
                });
            }

            sendNext().catch(function (error) {
                say(error.message || 'Falha no envio.', true);
                lock(false);
            });
        });
    }

    var form = document.getElementById('download-upload');
    if (form) {
        setup(form);
    }
})();
