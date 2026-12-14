export function uploadWithProgress({ url, file, fields = {}, onProgress = () => {} }) {
    return new Promise((resolve, reject) => {
        const xhr = new XMLHttpRequest();
        const body = new FormData();

        body.append('file', file);
        Object.entries(fields).forEach(([key, value]) => {
            if (value !== null && value !== undefined && value !== '') body.append(key, value);
        });

        xhr.open('POST', url);
        xhr.withCredentials = true;
        xhr.setRequestHeader('X-CSRF-TOKEN', document.querySelector('meta[name="csrf-token"]')?.content || '');
        xhr.setRequestHeader('Accept', 'application/json');
        xhr.upload.addEventListener('progress', (event) => {
            if (event.lengthComputable) onProgress(Math.min(100, Math.round((event.loaded / event.total) * 100)));
        });
        xhr.addEventListener('load', () => {
            let payload = {};
            try {
                payload = xhr.responseText ? JSON.parse(xhr.responseText) : {};
            } catch {
                payload = {};
            }

            if (xhr.status >= 200 && xhr.status < 300) {
                onProgress(100);
                resolve(payload);
                return;
            }

            const validationMessage = Object.values(payload.errors || {}).flat().find((message) => typeof message === 'string');
            reject(new Error(payload.message || validationMessage || 'Media belum berhasil diunggah.'));
        });
        xhr.addEventListener('error', () => reject(new Error('Koneksi terputus. Coba lagi.')));
        xhr.addEventListener('abort', () => reject(new Error('Upload dibatalkan.')));
        xhr.send(body);
    });
}
