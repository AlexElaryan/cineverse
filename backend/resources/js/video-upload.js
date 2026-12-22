import { Upload } from 'tus-js-client';

const root = document.querySelector('#stream-upload');

if (root instanceof HTMLElement) {
    const form = document.querySelector('#stream-upload-form');
    const contentType = document.querySelector('#stream-content-type');
    const contentSearch = document.querySelector('#stream-content-search');
    const contentId = document.querySelector('#stream-content-id');
    const name = document.querySelector('#stream-name');
    const fileInput = document.querySelector('#stream-file');
    const submit = document.querySelector('#stream-upload-submit');
    const pause = document.querySelector('#stream-upload-pause');
    const progressWrap = document.querySelector('#stream-upload-progress-wrap');
    const progress = document.querySelector('#stream-upload-progress');
    const percent = document.querySelector('#stream-upload-percent');
    const status = document.querySelector('#stream-upload-status');
    const error = document.querySelector('#stream-upload-error');
    const apiBase = root.dataset.apiBase;
    const csrfToken = root.dataset.csrfToken;
    const videoDriver = root.dataset.videoDriver ?? 'local';
    let upload;
    let selectedAssetId = '';
    let retryExistingAsset = false;

    async function request(path, method = 'GET', body) {
        const headers = { Accept: 'application/json' };

        if (body) {
            headers['Content-Type'] = 'application/json';
            headers['X-CSRF-TOKEN'] = csrfToken;
        }

        const response = await fetch(`${apiBase}${path}`, {
            method,
            headers,
            credentials: 'same-origin',
            body: body ? JSON.stringify(body) : undefined,
        });
        let payload;

        try {
            payload = await response.json();
        } catch {
            throw new Error('The server returned an invalid response.');
        }

        if (!response.ok) {
            throw new Error(payload.message || 'The request could not be completed.');
        }

        return payload;
    }

    async function uploadLocal(file) {
        const formData = new FormData();
        formData.append('name', name.value.trim());
        formData.append('assetable_type', contentType.value);
        formData.append('assetable_id', contentId.value);
        formData.append('file', file);

        const response = await fetch(`${apiBase}/local-uploads`, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
            credentials: 'same-origin',
            body: formData,
        });
        const payload = await response.json();
        if (!response.ok) {
            throw new Error(payload.message || 'The local upload could not be completed.');
        }
        return payload;
    }

    async function loadContentOptions() {
        const type = contentType.value;
        const search = new URLSearchParams({ type, q: contentSearch.value.trim() });
        const response = await request(`/content-options?${search.toString()}`);
        contentId.replaceChildren(new Option('Select content', ''));

        for (const item of response.data) {
            contentId.add(new Option(item.label, item.id));
        }
    }

    contentType.addEventListener('change', () => {
        contentId.replaceChildren(new Option('Search to select a movie or episode', ''));
        loadContentOptions().catch(() => {
            error.textContent = 'Could not load content options.';
            error.classList.remove('hidden');
        });
    });

    const retryAssetId = new URLSearchParams(window.location.search).get('retry');
    if (retryAssetId) {
        const retryButton = Array.from(document.querySelectorAll('[data-resume-asset]'))
            .find((button) => button.dataset.resumeAsset === retryAssetId);
        retryButton?.click();
    }

    let searchTimer;
    contentSearch.addEventListener('input', () => {
        window.clearTimeout(searchTimer);
        searchTimer = window.setTimeout(() => {
            loadContentOptions().catch(() => {
                error.textContent = 'Could not load content options.';
                error.classList.remove('hidden');
            });
        }, 250);
    });

    document.querySelectorAll('[data-resume-asset]').forEach((button) => {
        button.addEventListener('click', () => {
            selectedAssetId = button.dataset.resumeAsset;
            retryExistingAsset = button.dataset.resumeStatus === 'error';
            status.textContent = retryExistingAsset
                ? 'Choose the replacement file and start the retry.'
                : 'Choose the same file, then start to resume the upload.';
            progressWrap.classList.remove('hidden');
            fileInput.focus();
        });
    });

    pause.addEventListener('click', () => {
        if (!upload) return;

        if (pause.dataset.paused === 'true') {
            upload.start();
            pause.dataset.paused = 'false';
            pause.textContent = 'Pause';
            status.textContent = 'Uploading';
        } else {
            upload.abort();
            pause.dataset.paused = 'true';
            pause.textContent = 'Resume';
            status.textContent = 'Upload paused';
        }
    });

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        error.classList.add('hidden');

        const file = fileInput.files?.[0];

        if (!file) {
            error.textContent = 'Choose a video file to continue.';
            error.classList.remove('hidden');
            return;
        }

        submit.disabled = true;
        pause.disabled = true;
        progressWrap.classList.remove('hidden');
        status.textContent = 'Creating upload session';

        try {
            if (videoDriver === 'local') {
                if (!contentId.value) {
                    throw new Error('Select the movie or episode for this video.');
                }
                status.textContent = 'Uploading to private local storage';
                const localSession = await uploadLocal(file);
                selectedAssetId = localSession.data.id;
                status.textContent = 'Upload complete';
                percent.textContent = '100%';
                progress.value = 100;
                submit.disabled = false;
                pause.disabled = true;
                return;
            }

            let session;

            if (selectedAssetId && retryExistingAsset) {
                session = await request(`/${selectedAssetId}/retry`, 'POST', {
                    file_name: file.name,
                    file_type: file.type,
                    file_size: file.size,
                });
            } else if (selectedAssetId) {
                session = await request(`/${selectedAssetId}/upload-session`);
                if (
                    Number(session.data.file_size) !== file.size
                    || session.data.file_name !== file.name
                ) {
                    throw new Error('Select the original file with the same name and size to resume this upload.');
                }
            } else {
                if (!contentId.value) {
                    throw new Error('Select the movie or episode for this video.');
                }

                session = await request('/uploads', 'POST', {
                    name: name.value.trim(),
                    assetable_type: contentType.value,
                    assetable_id: contentId.value,
                    file_name: file.name,
                    file_type: file.type,
                    file_size: file.size,
                });
            }

            selectedAssetId = session.data.id;
            retryExistingAsset = false;
            status.textContent = 'Uploading directly to Cloudflare Stream';
            pause.disabled = false;
            pause.dataset.paused = 'false';
            pause.textContent = 'Pause';

            upload = new Upload(file, {
                uploadUrl: session.upload_url ?? session.data.upload_url,
                chunkSize: 10 * 1024 * 1024,
                retryDelays: [0, 1000, 3000, 5000],
                storeFingerprintForResuming: false,
                onProgress(bytesUploaded, bytesTotal) {
                    const value = Math.floor((bytesUploaded / bytesTotal) * 100);
                    progress.value = value;
                    percent.textContent = `${value}%`;
                },
                async onSuccess() {
                    status.textContent = 'Finalizing upload';

                    try {
                        await request(`/${selectedAssetId}/complete`, 'POST', {});
                        status.textContent = 'Upload complete. Cloudflare is processing the video.';
                        percent.textContent = '100%';
                        progress.value = 100;
                        pause.disabled = true;
                    } catch (completionError) {
                        error.textContent = completionError.message;
                        error.classList.remove('hidden');
                    }
                },
                onError() {
                    status.textContent = 'Upload interrupted';
                    error.textContent = 'The upload was interrupted. Resume with the same file or retry if the session has expired.';
                    error.classList.remove('hidden');
                    submit.disabled = false;
                    pause.disabled = true;
                },
            });
            upload.start();
        } catch (requestError) {
            error.textContent = requestError.message;
            error.classList.remove('hidden');
            submit.disabled = false;
            pause.disabled = true;
        }
    });

    loadContentOptions().catch(() => {
        error.textContent = 'Could not load content options.';
        error.classList.remove('hidden');
    });
}
