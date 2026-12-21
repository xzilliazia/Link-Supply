export const fetchApiData = async (url, options = {}) => {
    const apiBaseUrl = document.querySelector('meta[name="api-base-url"]')?.content.replace(/\/$/, '') || '';
    const apiUrl = url.startsWith('/api/') && apiBaseUrl
      ? `${apiBaseUrl}${url.slice(4)}`
      : url;
    const headers = new Headers(options.headers);
    headers.set('Accept', 'application/json');

    const accessToken = document.querySelector('meta[name="api-token"]')?.content;
    if (accessToken && !headers.has('Authorization')) {
      headers.set('Authorization', `Bearer ${accessToken}`);
    }

    const response = await fetch(apiUrl, { ...options, headers });
    let result;

    try {
      result = await response.json();
    } catch {
      if (apiUrl.endsWith('.php')) {
        throw new Error(`Endpoint ${apiUrl} tidak mengembalikan JSON. Pastikan situs dijalankan melalui server PHP, bukan Live Server atau file://.`);
      }
      throw new Error(`Respons API ${apiUrl} bukan JSON yang valid.`);
    }

    if (!response.ok) {
      throw new Error(result?.message || `Request API gagal (${response.status}).`);
    }
    if (!result || typeof result !== 'object' || Array.isArray(result) || result.success !== true || typeof result.message !== 'string' || !('data' in result)) {
      throw new Error(result?.message || `Format respons API ${apiUrl} tidak valid.`);
    }

    return result;
  };
