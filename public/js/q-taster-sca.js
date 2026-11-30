window.openQTasterSca = (url, encodedValues, evaluationId) => new Promise(resolve => {
    const panel = document.getElementById('taster-sca-dialog');
    const frame = document.getElementById('taster-sca-frame');
    const values = JSON.parse(encodedValues);
    let result = null;
    if (panel.open) {
        resolve(null);
        return;
    }

    const receive = async (event) => {
        if (event.origin !== window.location.origin || event.source !== frame.contentWindow) return;
        if (event.data?.type === 'q-taster-sca-ready') {
            frame.contentWindow.postMessage({ type: 'q-taster-sca-values', values }, window.location.origin);
        } else if (event.data?.type === 'q-taster-sca-result') {
            const values = event.data.values;
            if (evaluationId != null) {
                try {
                    const host = window.qTasterHost;
                    const response = await fetch(host.apiBase + '/cupping/evaluations/' + evaluationId + '/sca', {
                        method: 'PATCH',
                        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': host.csrfToken },
                        body: JSON.stringify({ sca: values }),
                    });
                    if (!response.ok) throw new Error();
                } catch {
                    frame.contentWindow.postMessage({ type: 'q-taster-sca-error' }, window.location.origin);
                    return;
                }
            }
            if (panel.open) {
                result = JSON.stringify(values);
                panel.close();
            }
        }
    };

    panel.addEventListener('close', () => {
        window.removeEventListener('message', receive);
        frame.removeAttribute('src');
        resolve(result);
    }, { once: true });
    window.addEventListener('message', receive);
    frame.src = url;
    panel.showModal();
});
