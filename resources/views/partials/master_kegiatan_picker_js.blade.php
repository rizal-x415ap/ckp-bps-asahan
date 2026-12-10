<script>
window.fetchMasterKegiatanList = window.fetchMasterKegiatanList || async function ({ url, q, userId, tahun, context, limit = 30, signal }) {
    const params = new URLSearchParams({
        q: q || '',
        user_id: userId || '',
        tahun: tahun || '',
        context: context || 'ckp',
        limit: String(limit)
    });
    const resp = await fetch(url + '?' + params.toString(), {
        headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
        signal
    });
    if (!resp.ok) {
        throw new Error('HTTP ' + resp.status);
    }
    return await resp.json();
};
</script>
