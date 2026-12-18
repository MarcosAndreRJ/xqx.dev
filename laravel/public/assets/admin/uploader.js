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
        var status = document.getElementById('dl-status');
        var submit = form.querySelector('button[type="submit"]');
        var chunkUrl = form.getAttribute('data-chunk-url');
        var finishUrl = form.getAttribute('data-finish-url');
        var token = form.getAttribute('data-token');

        function say(text) {
            if (status) {
                status.textContent = text;
            }
        }

        function showProgress(value) {
            if (progress) {
                progress.hidden = false;
                progress.value = Math.min(99, Math.round(value));
            }
        }

        function lock(busy) {
            if (submit) {
                submit.disabled = busy;
            }
        }

        form.addEventListener('submit', function (event) {
            event.preventDefault();

            var file = fileInput && fileInput.files && fileInput.files[0];
            if (!file) {
                say('Escolha um arquivo.');
                return;
            }
            if (file.size === 0) {
                say('O arquivo está vazio.');
                return;
            }

            var uploadId = newUploadId();
            var total = Math.ceil(file.size / CHUNK_SIZE);
            var index = 0;

            lock(true);
            say('Enviando ' + file.name + '...');
            showProgress(0);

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
                    showProgress(((start + loaded) / file.size) * 100);
                }).then(function () {
                    index++;
                    showProgress((index / total) * 100);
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
                    showProgress(100);
                    say('Instalador enviado. Atualizando a página...');
                    window.location.reload();
                });
            }

            sendNext().catch(function (error) {
                say(error.message || 'Falha no envio.');
                lock(false);
            });
        });
    }

    var form = document.getElementById('download-upload');
    if (form) {
        setup(form);
    }
})();
