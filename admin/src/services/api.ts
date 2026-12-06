declare global {
  interface Window {
    gseoData?: {
      apiUrl: string;
      nonce: string;
      adminUrl: string;
      siteUrl: string;
      brandColor: string;
      pluginVersion: string;
      currentTab: string;
    };
  }
}

const getApiUrl = () => window.gseoData?.apiUrl || '/wp-json/gseo/v1';
const getNonce = () => window.gseoData?.nonce || '';

export const api = {
  async get(endpoint: string) {
    const res = await fetch(`${getApiUrl()}${endpoint}`, {
      headers: {
        'X-WP-Nonce': getNonce(),
      },
    });
    return res.json();
  },

  async post(endpoint: string, body: any) {
    const res = await fetch(`${getApiUrl()}${endpoint}`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-WP-Nonce': getNonce(),
      },
      body: JSON.stringify(body),
    });
    return res.json();
  },

  async delete(endpoint: string) {
    const res = await fetch(`${getApiUrl()}${endpoint}`, {
      method: 'DELETE',
      headers: {
        'X-WP-Nonce': getNonce(),
      },
    });
    return res.json();
  },
};
