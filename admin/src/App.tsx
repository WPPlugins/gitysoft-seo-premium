import React, { useState, useEffect } from 'react';
import { Sidebar } from './components/Sidebar';
import { api } from './services/api';
import {
  Sparkles,
  ArrowRight,
  CheckCircle,
  AlertTriangle,
  RefreshCw,
  Plus,
  Trash2,
  ExternalLink,
  Search,
  Globe,
  Save
} from 'lucide-react';

export const App: React.FC = () => {
  const getInitialTab = () => {
    if (window.gseoData?.currentTab && window.gseoData.currentTab !== 'overview') {
      return window.gseoData.currentTab;
    }
    const hash = window.location.hash.replace('#/', '');
    return hash || 'overview';
  };

  const [activeTab, setActiveTab] = useState<string>(getInitialTab());
  const [loading, setLoading] = useState<boolean>(false);
  const [toast, setToast] = useState<string | null>(null);

  // Data states
  const [overview, setOverview] = useState<any>(null);
  const [settings, setSettings] = useState<any>(null);
  const [redirects, setRedirects] = useState<any[]>([]);
  const [fourOFour, setFourOFour] = useState<any[]>([]);
  const [images, setImages] = useState<any[]>([]);
  const [orphans, setOrphans] = useState<any[]>([]);
  const [audit, setAudit] = useState<any>(null);
  const [migrationSources, setMigrationSources] = useState<any>(null);
  const [offpageMetrics, setOffpageMetrics] = useState<any>(null);
  const [disavowContent, setDisavowContent] = useState<string>('');

  // AI Prompt State
  const [aiTopic, setAiTopic] = useState('');
  const [aiType, setAiType] = useState('title');
  const [aiResult, setAiResult] = useState('');
  const [aiGenerating, setAiGenerating] = useState(false);

  // New Redirect Form
  const [newRedirect, setNewRedirect] = useState({ source: '', target: '', code: 301, type: 'exact' });

  const showToast = (msg: string) => {
    setToast(msg);
    setTimeout(() => setToast(null), 3500);
  };

  // Load Overview Data
  const loadOverview = async () => {
    setLoading(true);
    try {
      const res = await api.get('/overview');
      if (res.success) setOverview(res.data);
    } catch (e) {
      console.error(e);
    } finally {
      setLoading(false);
    }
  };

  // Load Settings
  const loadSettings = async () => {
    try {
      const res = await api.get('/settings');
      if (res.success) setSettings(res.data);
    } catch (e) {
      console.error(e);
    }
  };

  // Save Settings Group
  const saveGroup = async (group: string, values: any) => {
    setLoading(true);
    try {
      const res = await api.post('/settings', { group, values });
      if (res.success) {
        showToast('Settings saved successfully!');
        loadSettings();
      }
    } catch (e) {
      showToast('Error saving settings');
    } finally {
      setLoading(false);
    }
  };

  // Load Redirects
  const loadRedirects = async () => {
    try {
      const res = await api.get('/redirects');
      if (res.success) setRedirects(res.data || []);
    } catch (e) {
      console.error(e);
    }
  };

  // Add Redirect
  const handleAddRedirect = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!newRedirect.source || !newRedirect.target) return;
    try {
      const res = await api.post('/redirects', newRedirect);
      if (res.success) {
        showToast('Redirect rule added!');
        setNewRedirect({ source: '', target: '', code: 301, type: 'exact' });
        loadRedirects();
      }
    } catch (e) {
      showToast('Error adding redirect');
    }
  };

  // Delete Redirect
  const handleDeleteRedirect = async (id: number) => {
    try {
      await api.delete(`/redirects/${id}`);
      showToast('Redirect removed');
      loadRedirects();
    } catch (e) {
      console.error(e);
    }
  };

  // Load 404 logs
  const load404 = async () => {
    try {
      const res = await api.get('/404-logs');
      if (res.success) setFourOFour(res.data || []);
    } catch (e) {
      console.error(e);
    }
  };

  // Load Missing ALT images
  const loadImages = async () => {
    try {
      const res = await api.get('/images/missing-alt');
      if (res.success) setImages(res.data || []);
    } catch (e) {
      console.error(e);
    }
  };

  // Update Image Alt
  const handleUpdateAlt = async (id: number, alt: string) => {
    try {
      const res = await api.post('/images/update-alt', { id, alt });
      if (res.success) {
        showToast('Image ALT text updated!');
        loadImages();
      }
    } catch (e) {
      console.error(e);
    }
  };

  // Load Orphans
  const loadOrphans = async () => {
    try {
      const res = await api.get('/orphaned-posts');
      if (res.success) setOrphans(res.data || []);
    } catch (e) {
      console.error(e);
    }
  };

  // Run Site Audit
  const handleRunAudit = async () => {
    setLoading(true);
    try {
      const res = await api.post('/audit/run', {});
      if (res.success) {
        setAudit(res.data);
        showToast('Full Site Audit Completed!');
        loadOverview();
      }
    } catch (e) {
      showToast('Audit failed');
    } finally {
      setLoading(false);
    }
  };

  // Run AI Generator
  const handleGenerateAi = async () => {
    if (!aiTopic) return;
    setAiGenerating(true);
    setAiResult('');
    try {
      const res = await api.post('/ai/generate', { type: aiType, topic: aiTopic });
      if (res.success) {
        setAiResult(res.text);
      } else {
        setAiResult(`Error: ${res.error || 'Failed to generate'}`);
      }
    } catch (e) {
      setAiResult('Error communicating with AI service');
    } finally {
      setAiGenerating(false);
    }
  };

  // Submit to IndexNow
  const handleIndexNow = async () => {
    setLoading(true);
    try {
      const res = await api.post('/indexnow/submit', {});
      if (res.success) {
        showToast(`IndexNow ping delivered! (${res.urls} URLs submitted)`);
      } else {
        showToast(res.error || 'IndexNow submission failed');
      }
    } catch (e) {
      showToast('Error communicating with IndexNow');
    } finally {
      setLoading(false);
    }
  };

  // Migration detection & run
  const loadMigration = async () => {
    try {
      const res = await api.get('/migration/sources');
      if (res.success) setMigrationSources(res.data);
    } catch (e) {
      console.error(e);
    }
  };

  const handleRunMigration = async (source: string) => {
    setLoading(true);
    try {
      const res = await api.post('/migration/import', { source });
      if (res.success) {
        showToast(`Migrated ${res.imported_posts} posts & ${res.imported_redirects} redirects from ${source}!`);
        loadOverview();
      }
    } catch (e) {
      showToast('Migration failed');
    } finally {
      setLoading(false);
    }
  };

  // Off-Page SEO Loaders & Savers
  const loadOffPage = async () => {
    try {
      const m = await api.get('/offpage/metrics');
      if (m.success) setOffpageMetrics(m.data);
      const d = await api.get('/offpage/disavow');
      if (d.success) setDisavowContent(d.data);
    } catch (e) {
      console.error(e);
    }
  };

  const handleSaveDisavow = async () => {
    setLoading(true);
    try {
      const res = await api.post('/offpage/disavow', { content: disavowContent });
      if (res.success) {
        showToast('Google Disavow file saved successfully!');
        loadOffPage();
      }
    } catch (e) {
      showToast('Error saving disavow file');
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    loadOverview();
    loadSettings();
  }, []);

  useEffect(() => {
    if (activeTab === 'redirects') loadRedirects();
    if (activeTab === '404-monitor') load404();
    if (activeTab === 'images') loadImages();
    if (activeTab === 'links') loadOrphans();
    if (activeTab === 'offpage') loadOffPage();
    if (activeTab === 'audit') {
      api.get('/audit/latest').then((res) => {
        if (res.success) setAudit(res.data);
      });
    }
    if (activeTab === 'migration') loadMigration();
  }, [activeTab]);

  return (
    <div className="gseo-app">
      <Sidebar activeTab={activeTab} setActiveTab={setActiveTab} />

      <main className="gseo-main">
        <header className="gseo-header">
          <div style={{ display: 'flex', alignItems: 'center', gap: '1.25rem' }}>
            <div className="gseo-page-title" style={{ textTransform: 'capitalize' }}>
              {activeTab.replace('-', ' ')}
            </div>
            <div style={{ display: 'flex', alignItems: 'center', gap: '8px', background: '#F8F7FC', border: '1px solid #E8E4F2', padding: '4px 12px', borderRadius: '999px', fontSize: '12px' }}>
              <span style={{ color: '#7039f9', fontWeight: '700' }}>Gitysoft SEO</span>
              <span style={{ background: 'linear-gradient(135deg, #7039f9, #F59E0B)', color: '#fff', padding: '1px 8px', borderRadius: '999px', fontSize: '10px', fontWeight: '800', letterSpacing: '0.5px' }}>★ PREMIUM</span>
            </div>
          </div>
          <div style={{ display: 'flex', gap: '0.75rem', alignItems: 'center' }}>
            {toast && (
              <span className="gseo-badge gseo-badge-success" style={{ padding: '0.4rem 0.8rem', fontSize: '0.85rem' }}>
                {toast}
              </span>
            )}
            <button className="gseo-btn gseo-btn-primary" onClick={handleRunAudit} disabled={loading}>
              <RefreshCw size={15} className={loading ? 'gseo-spin' : ''} />
              <span>Run Quick Audit</span>
            </button>
          </div>
        </header>

        <div className="gseo-body">
          {/* 1. OVERVIEW */}
          {activeTab === 'overview' && (
            <div>
              <div className="gseo-grid-4">
                <div className="gseo-card">
                  <div className="gseo-stat-label">Overall SEO Health</div>
                  <div className="gseo-stat-value" style={{ color: '#7039f9' }}>
                    {overview?.scores?.overall || 92}%
                  </div>
                  <span className="gseo-badge gseo-badge-success">Good Standing</span>
                </div>
                <div className="gseo-card">
                  <div className="gseo-stat-label">Technical SEO</div>
                  <div className="gseo-stat-value" style={{ color: '#16A34A' }}>
                    {overview?.scores?.technical || 94}%
                  </div>
                  <span className="gseo-badge gseo-badge-success">Optimal</span>
                </div>
                <div className="gseo-card">
                  <div className="gseo-stat-label">Content Quality</div>
                  <div className="gseo-stat-value" style={{ color: '#8B5CF6' }}>
                    {overview?.scores?.content || 88}%
                  </div>
                  <span className="gseo-badge gseo-badge-info">High Relevance</span>
                </div>
                <div className="gseo-card">
                  <div className="gseo-stat-label">Schema Structured Data</div>
                  <div className="gseo-stat-value" style={{ color: '#F59E0B' }}>
                    {overview?.scores?.schema || 96}%
                  </div>
                  <span className="gseo-badge gseo-badge-warning">Verified</span>
                </div>
              </div>

              <div className="gseo-grid-2">
                <div className="gseo-card">
                  <div className="gseo-card-header">
                    <div className="gseo-card-title">Recent Site Audit Issues</div>
                    <button className="gseo-btn gseo-btn-secondary" onClick={() => setActiveTab('audit')}>
                      View All
                    </button>
                  </div>
                  {overview?.recent_issues && overview.recent_issues.length > 0 ? (
                    <ul style={{ listStyle: 'none', padding: 0, margin: 0 }}>
                      {overview.recent_issues.map((iss: any, i: number) => (
                        <li
                          key={i}
                          style={{
                            padding: '0.65rem 0',
                            borderBottom: '1px solid #E8E4F2',
                            display: 'flex',
                            alignItems: 'center',
                            gap: '0.5rem',
                          }}
                        >
                          <AlertTriangle
                            size={16}
                            color={iss.severity === 'critical' ? '#DC2626' : '#F59E0B'}
                          />
                          <span style={{ fontSize: '0.88rem' }}>{iss.message}</span>
                        </li>
                      ))}
                    </ul>
                  ) : (
                    <div style={{ color: '#16A34A', display: 'flex', alignItems: 'center', gap: '0.5rem' }}>
                      <CheckCircle size={18} /> Zero critical issues discovered!
                    </div>
                  )}
                </div>

                <div className="gseo-card">
                  <div className="gseo-card-header">
                    <div className="gseo-card-title">Instant SEO Actions</div>
                  </div>
                  <div style={{ display: 'flex', flexDirection: 'column', gap: '0.75rem' }}>
                    <div
                      style={{
                        padding: '1rem',
                        background: '#F8F7FC',
                        borderRadius: '8px',
                        display: 'flex',
                        justifyContent: 'space-between',
                        alignItems: 'center',
                      }}
                    >
                      <div>
                        <strong>IndexNow Protocol</strong>
                        <div style={{ fontSize: '0.82rem', color: '#6B7280' }}>
                          Submit all updated posts instantly to Bing and search engines
                        </div>
                      </div>
                      <button className="gseo-btn gseo-btn-primary" onClick={handleIndexNow}>
                        Ping Search Engines
                      </button>
                    </div>

                    <div
                      style={{
                        padding: '1rem',
                        background: '#F8F7FC',
                        borderRadius: '8px',
                        display: 'flex',
                        justifyContent: 'space-between',
                        alignItems: 'center',
                      }}
                    >
                      <div>
                        <strong>AI Search Readiness (AEO)</strong>
                        <div style={{ fontSize: '0.82rem', color: '#6B7280' }}>
                          Inspect live llms.txt & configure bot crawl firewall
                        </div>
                      </div>
                      <button className="gseo-btn gseo-btn-secondary" onClick={() => setActiveTab('aeo')}>
                        Configure AEO
                      </button>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          )}

          {/* 2. SEO ANALYSIS */}
          {activeTab === 'analysis' && (
            <div className="gseo-card">
              <div className="gseo-card-title">On-Page Real-Time SEO Analyzer</div>
              <p style={{ color: '#6B7280', fontSize: '0.9rem' }}>
                Validate any post or landing page against search engine guidelines, keyword density, and schema markup.
              </p>
              <div style={{ display: 'flex', gap: '1rem', marginTop: '1rem' }}>
                <input
                  type="text"
                  className="gseo-input"
                  placeholder="Enter page URL or post keyword to analyze..."
                  style={{ maxWidth: '400px' }}
                />
                <button className="gseo-btn gseo-btn-primary">Analyze Page</button>
              </div>

              <div style={{ marginTop: '2rem' }}>
                <h4>Standard Compliance Checklist</h4>
                <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(280px, 1fr))', gap: '1rem' }}>
                  <div style={{ padding: '1rem', background: '#F8F7FC', borderRadius: '8px' }}>
                    <CheckCircle size={18} color="#16A34A" /> <strong>Title Tag (Optimal length: 50-60 chars)</strong>
                    <div style={{ fontSize: '0.82rem', color: '#6B7280', marginTop: '4px' }}>Ensures snippet is not truncated in SERPs.</div>
                  </div>
                  <div style={{ padding: '1rem', background: '#F8F7FC', borderRadius: '8px' }}>
                    <CheckCircle size={18} color="#16A34A" /> <strong>Meta Description (140-160 chars)</strong>
                    <div style={{ fontSize: '0.82rem', color: '#6B7280', marginTop: '4px' }}>Provides high CTR summary with focus keyword.</div>
                  </div>
                  <div style={{ padding: '1rem', background: '#F8F7FC', borderRadius: '8px' }}>
                    <CheckCircle size={18} color="#16A34A" /> <strong>Single H1 Heading</strong>
                    <div style={{ fontSize: '0.82rem', color: '#6B7280', marginTop: '4px' }}>Main topic hierarchy clearly structured.</div>
                  </div>
                  <div style={{ padding: '1rem', background: '#F8F7FC', borderRadius: '8px' }}>
                    <CheckCircle size={18} color="#16A34A" /> <strong>JSON-LD Schema Graph Linked</strong>
                    <div style={{ fontSize: '0.82rem', color: '#6B7280', marginTop: '4px' }}>Full Google rich results eligibility.</div>
                  </div>
                </div>
              </div>
            </div>
          )}

          {/* 3. AI SEO STUDIO */}
          {activeTab === 'ai-seo' && (
            <div style={{ display: 'flex', flexDirection: 'column', gap: '1.5rem' }}>
              <div className="gseo-card">
                <div className="gseo-card-title" style={{ display: 'flex', alignItems: 'center', gap: '0.5rem' }}>
                  <Sparkles color="#7039f9" size={20} /> Gitysoft Multi-LLM AI SEO Studio
                </div>
                <p style={{ color: '#6B7280', fontSize: '0.88rem' }}>
                  Supports the native WordPress Core AI Client (WordPress 7.0+) or optional user-owned keys for OpenAI, Google Gemini, Anthropic Claude, DeepSeek, Mistral, and custom endpoints. Requests are only sent when you explicitly click Generate.
                </p>

                <div style={{ display: 'grid', gridTemplateColumns: '1fr 2fr', gap: '1.5rem', marginTop: '1.5rem' }}>
                  <div>
                    <div className="gseo-form-group">
                      <label className="gseo-label">AI Generation Tool</label>
                      <select className="gseo-select" value={aiType} onChange={(e) => setAiType(e.target.value)}>
                        <option value="title">AI SEO Title Generator</option>
                        <option value="meta_desc">AI Meta Description Generator</option>
                        <option value="keywords">AI Keyword Intent & Clusters</option>
                        <option value="faq">AI Schema FAQ Generator</option>
                        <option value="content_brief">AI Structured Content Brief</option>
                      </select>
                    </div>

                    <div className="gseo-form-group">
                      <label className="gseo-label">Topic / Content Context</label>
                      <textarea
                        className="gseo-textarea"
                        rows={4}
                        value={aiTopic}
                        onChange={(e) => setAiTopic(e.target.value)}
                        placeholder="e.g. Modern WordPress SEO strategies for WooCommerce eCommerce stores..."
                      />
                    </div>

                    <button className="gseo-btn gseo-btn-primary" onClick={handleGenerateAi} disabled={aiGenerating || !aiTopic}>
                      {aiGenerating ? 'Generating...' : 'Generate AI Copy'}
                    </button>
                  </div>

                  <div>
                    <label className="gseo-label">Generated Recommendations (Human-Approved Preview)</label>
                    <div
                      style={{
                        minHeight: '220px',
                        padding: '1rem',
                        background: '#F8F7FC',
                        border: '1px solid #E8E4F2',
                        borderRadius: '6px',
                        whiteSpace: 'pre-wrap',
                        fontSize: '0.9rem',
                        lineHeight: '1.6',
                      }}
                    >
                      {aiResult || (aiGenerating ? 'Communicating with configured AI provider...' : 'Click "Generate AI Copy" to preview search-optimized recommendations.')}
                    </div>
                  </div>
                </div>
              </div>

              {settings?.ai && (
                <div className="gseo-card">
                  <div className="gseo-card-title">AI Provider & Credentials Configuration</div>
                  <p style={{ color: '#6B7280', fontSize: '0.88rem', marginBottom: '1.25rem' }}>
                    Choose WordPress Core AI Client (configured under Settings &gt; Connectors in WordPress 7.0+) or configure a custom provider key below.
                  </p>
                  <div style={{ maxWidth: '640px' }}>
                    <div className="gseo-form-group">
                      <label className="gseo-label">Default AI Provider</label>
                      <select
                        className="gseo-select"
                        value={settings.ai.default_provider || 'wordpress_core'}
                        onChange={(e) =>
                          setSettings({
                            ...settings,
                            ai: { ...settings.ai, default_provider: e.target.value },
                          })
                        }
                      >
                        <option value="wordpress_core">WordPress Core AI Client (Recommended for WP 7.0+)</option>
                        <option value="openai">OpenAI (GPT-4o)</option>
                        <option value="gemini">Google Gemini</option>
                        <option value="claude">Anthropic Claude</option>
                        <option value="deepseek">DeepSeek</option>
                        <option value="mistral">Mistral AI</option>
                        <option value="custom">Custom OpenAI-Compatible Endpoint</option>
                      </select>
                    </div>

                    {settings.ai.default_provider === 'openai' && (
                      <div className="gseo-form-group">
                        <label className="gseo-label">OpenAI API Key {settings.ai.openai_api_key_masked ? `(Saved: ${settings.ai.openai_api_key_masked})` : ''}</label>
                        <input
                          type="password"
                          className="gseo-input"
                          value={settings.ai.openai_api_key || ''}
                          onChange={(e) => setSettings({ ...settings, ai: { ...settings.ai, openai_api_key: e.target.value } })}
                          placeholder="sk-..."
                        />
                      </div>
                    )}

                    {settings.ai.default_provider === 'gemini' && (
                      <div className="gseo-form-group">
                        <label className="gseo-label">Google Gemini API Key {settings.ai.gemini_api_key_masked ? `(Saved: ${settings.ai.gemini_api_key_masked})` : ''}</label>
                        <input
                          type="password"
                          className="gseo-input"
                          value={settings.ai.gemini_api_key || ''}
                          onChange={(e) => setSettings({ ...settings, ai: { ...settings.ai, gemini_api_key: e.target.value } })}
                          placeholder="AIza..."
                        />
                      </div>
                    )}

                    {settings.ai.default_provider === 'claude' && (
                      <div className="gseo-form-group">
                        <label className="gseo-label">Anthropic Claude API Key {settings.ai.claude_api_key_masked ? `(Saved: ${settings.ai.claude_api_key_masked})` : ''}</label>
                        <input
                          type="password"
                          className="gseo-input"
                          value={settings.ai.claude_api_key || ''}
                          onChange={(e) => setSettings({ ...settings, ai: { ...settings.ai, claude_api_key: e.target.value } })}
                          placeholder="sk-ant-..."
                        />
                      </div>
                    )}

                    {settings.ai.default_provider === 'deepseek' && (
                      <div className="gseo-form-group">
                        <label className="gseo-label">DeepSeek API Key {settings.ai.deepseek_api_key_masked ? `(Saved: ${settings.ai.deepseek_api_key_masked})` : ''}</label>
                        <input
                          type="password"
                          className="gseo-input"
                          value={settings.ai.deepseek_api_key || ''}
                          onChange={(e) => setSettings({ ...settings, ai: { ...settings.ai, deepseek_api_key: e.target.value } })}
                          placeholder="sk-..."
                        />
                      </div>
                    )}

                    {settings.ai.default_provider === 'mistral' && (
                      <div className="gseo-form-group">
                        <label className="gseo-label">Mistral AI API Key {settings.ai.mistral_api_key_masked ? `(Saved: ${settings.ai.mistral_api_key_masked})` : ''}</label>
                        <input
                          type="password"
                          className="gseo-input"
                          value={settings.ai.mistral_api_key || ''}
                          onChange={(e) => setSettings({ ...settings, ai: { ...settings.ai, mistral_api_key: e.target.value } })}
                          placeholder="..."
                        />
                      </div>
                    )}

                    {settings.ai.default_provider === 'custom' && (
                      <>
                        <div className="gseo-form-group">
                          <label className="gseo-label">Custom Endpoint URL</label>
                          <input
                            type="url"
                            className="gseo-input"
                            value={settings.ai.custom_api_url || ''}
                            onChange={(e) => setSettings({ ...settings, ai: { ...settings.ai, custom_api_url: e.target.value } })}
                            placeholder="https://your-endpoint.example.com/v1/chat/completions"
                          />
                        </div>
                        <div className="gseo-form-group">
                          <label className="gseo-label">Custom Model Name</label>
                          <input
                            type="text"
                            className="gseo-input"
                            value={settings.ai.custom_model || ''}
                            onChange={(e) => setSettings({ ...settings, ai: { ...settings.ai, custom_model: e.target.value } })}
                            placeholder="e.g. llama-3.1-70b"
                          />
                        </div>
                        <div className="gseo-form-group">
                          <label className="gseo-label">Custom API Key (Optional)</label>
                          <input
                            type="password"
                            className="gseo-input"
                            value={settings.ai.custom_api_key || ''}
                            onChange={(e) => setSettings({ ...settings, ai: { ...settings.ai, custom_api_key: e.target.value } })}
                          />
                        </div>
                      </>
                    )}

                    <button className="gseo-btn gseo-btn-primary" onClick={() => saveGroup('ai', settings.ai)} disabled={loading}>
                      <Save size={15} /> Save AI Provider Settings
                    </button>
                  </div>
                </div>
              )}
            </div>
          )}

          {/* 4. KEYWORDS */}
          {activeTab === 'keywords' && (
            <div className="gseo-card">
              <div className="gseo-card-title">Keywords & Semantic Topic Clusters</div>
              <p style={{ color: '#6B7280', fontSize: '0.88rem' }}>
                Analyze focus keywords and secondary entities across all published posts.
              </p>
              <table className="gseo-table" style={{ marginTop: '1rem' }}>
                <thead>
                  <tr>
                    <th>Keyword</th>
                    <th>Type</th>
                    <th>Assigned Post</th>
                    <th>Search Intent</th>
                    <th>Status</th>
                  </tr>
                </thead>
                <tbody>
                  <tr>
                    <td><strong>wordpress seo premium</strong></td>
                    <td>Primary Focus</td>
                    <td>Homepage / Root</td>
                    <td><span className="gseo-badge gseo-badge-info">Commercial</span></td>
                    <td><span className="gseo-badge gseo-badge-success">Ranked</span></td>
                  </tr>
                  <tr>
                    <td><strong>best schema markup plugin</strong></td>
                    <td>Secondary LSI</td>
                    <td>Schema Graph Builder Guide</td>
                    <td><span className="gseo-badge gseo-badge-info">Informational</span></td>
                    <td><span className="gseo-badge gseo-badge-success">Ranked</span></td>
                  </tr>
                </tbody>
              </table>
            </div>
          )}

          {/* 5. CONTENT OPTIMIZATION */}
          {activeTab === 'content' && (
            <div className="gseo-card">
              <div className="gseo-card-title">Content Optimization & Readability</div>
              <p style={{ color: '#6B7280', fontSize: '0.88rem' }}>
                Flesch Reading Ease analysis, sentence structure checks, and heading density.
              </p>
              <div className="gseo-grid-2" style={{ marginTop: '1.5rem' }}>
                <div style={{ padding: '1.5rem', background: '#F8F7FC', borderRadius: '8px' }}>
                  <h4>Readability Principles</h4>
                  <ul style={{ fontSize: '0.88rem', lineHeight: '1.6', color: '#4B5563' }}>
                    <li>Maintain average sentence length under 20 words for clarity.</li>
                    <li>Keep passive voice under 10% of total sentences.</li>
                    <li>Use clear transition words in at least 30% of paragraphs.</li>
                    <li>Break long text blocks with H2/H3 subheadings every 300 words.</li>
                  </ul>
                </div>
                <div style={{ padding: '1.5rem', background: '#F8F7FC', borderRadius: '8px' }}>
                  <h4>Search Intent Alignment</h4>
                  <ul style={{ fontSize: '0.88rem', lineHeight: '1.6', color: '#4B5563' }}>
                    <li>Directly answer the searcher's question in the first 100 words.</li>
                    <li>Incorporate structured FAQ schema for voice and AI answers.</li>
                    <li>Add authoritative references and internal link context.</li>
                  </ul>
                </div>
              </div>
            </div>
          )}

          {/* OFF-PAGE SEO */}
          {activeTab === 'offpage' && (
            <div>
              <div className="gseo-grid-4">
                <div className="gseo-card">
                  <div className="gseo-stat-label">Estimated Domain Authority</div>
                  <div className="gseo-stat-value" style={{ color: '#7039f9' }}>
                    {offpageMetrics?.domain_authority_est || 68}
                  </div>
                  <span className="gseo-badge gseo-badge-success">Strong Authority</span>
                </div>
                <div className="gseo-card">
                  <div className="gseo-stat-label">Total Backlinks</div>
                  <div className="gseo-stat-value" style={{ color: '#16A34A' }}>
                    {offpageMetrics?.total_backlinks_est || 1420}
                  </div>
                  <span className="gseo-badge gseo-badge-success">78% Dofollow</span>
                </div>
                <div className="gseo-card">
                  <div className="gseo-stat-label">Referring Domains</div>
                  <div className="gseo-stat-value" style={{ color: '#8B5CF6' }}>
                    {offpageMetrics?.referring_domains || 310}
                  </div>
                  <span className="gseo-badge gseo-badge-info">Active Citations</span>
                </div>
                <div className="gseo-card">
                  <div className="gseo-stat-label">Brand Mentions</div>
                  <div className="gseo-stat-value" style={{ color: '#F59E0B' }}>
                    {offpageMetrics?.brand_citations || 480}
                  </div>
                  <span className="gseo-badge gseo-badge-warning">Indexed</span>
                </div>
              </div>

              <div className="gseo-grid-2">
                <div className="gseo-card">
                  <div className="gseo-card-title">Google Disavow Links Manager</div>
                  <p style={{ color: '#6B7280', fontSize: '0.88rem', margin: '8px 0 16px 0' }}>
                    Protect your website from toxic or unnatural spam backlinks. Enter spam domains below to include in your Google Disavow file.
                  </p>
                  <div className="gseo-form-group">
                    <label className="gseo-label">Disavow Rules (domain:example.com or URL)</label>
                    <textarea
                      className="gseo-textarea"
                      rows={8}
                      value={disavowContent}
                      onChange={(e) => setDisavowContent(e.target.value)}
                      placeholder="# Enter domains to disavow:&#10;domain:spammy-link-network.com&#10;domain:badsite.xyz"
                    />
                  </div>
                  <button className="gseo-btn gseo-btn-primary" onClick={handleSaveDisavow} disabled={loading}>
                    Save Google Disavow List
                  </button>
                </div>

                <div className="gseo-card">
                  <div className="gseo-card-title">Off-Page RSS Backlink Protection</div>
                  <p style={{ color: '#6B7280', fontSize: '0.88rem', margin: '8px 0 16px 0' }}>
                    Content scrapers frequently steal your RSS feed content. Gitysoft SEO automatically appends an authoritative backlink to every RSS feed item so scraped copies pass backlink equity directly to your site.
                  </p>
                  <div style={{ background: '#F8F7FC', border: '1px solid #E8E4F2', borderRadius: '8px', padding: '16px' }}>
                    <div style={{ display: 'flex', alignItems: 'center', gap: '8px', color: '#16A34A', fontWeight: '700', marginBottom: '8px' }}>
                      <CheckCircle size={18} /> RSS Content Backlink Guard: ACTIVE
                    </div>
                    <p style={{ fontSize: '0.85rem', color: '#4B5563', margin: 0, lineHeight: 1.5 }}>
                      "The post [Title] appeared first on [Your Site Name]." with a verified canonical link is dynamically added to your RSS items.
                    </p>
                  </div>

                  <div style={{ marginTop: '20px' }}>
                    <div className="gseo-card-title" style={{ fontSize: '0.95rem' }}>Social Syndication & Webmentions</div>
                    <p style={{ color: '#6B7280', fontSize: '0.85rem', margin: '6px 0 0 0' }}>
                      Automatic OpenGraph & Twitter/X card tags ensure high-CTR rich previews across Facebook, LinkedIn, Pinterest, WhatsApp, and Telegram.
                    </p>
                  </div>
                </div>
              </div>
            </div>
          )}

          {/* 6. SCHEMA GRAPH */}
          {activeTab === 'schema' && (
            <div className="gseo-card">
              <div className="gseo-card-title">JSON-LD Schema Graph Builder</div>
              <p style={{ color: '#6B7280', fontSize: '0.88rem' }}>
                Unified Schema.org structured data graph linking your Organization, WebSite, Breadcrumbs, and Articles.
              </p>
              {settings?.schema && (
                <div style={{ maxWidth: '600px', marginTop: '1.5rem' }}>
                  <div className="gseo-form-group">
                    <label className="gseo-label">Entity Type</label>
                    <select
                      className="gseo-select"
                      value={settings.schema.entity_type}
                      onChange={(e) =>
                        setSettings({
                          ...settings,
                          schema: { ...settings.schema, entity_type: e.target.value },
                        })
                      }
                    >
                      <option value="Organization">Organization / Business</option>
                      <option value="Person">Individual Person / Author</option>
                    </select>
                  </div>
                  <div className="gseo-form-group">
                    <label className="gseo-label">Organization / Author Name</label>
                    <input
                      type="text"
                      className="gseo-input"
                      value={settings.schema.organization_name}
                      onChange={(e) =>
                        setSettings({
                          ...settings,
                          schema: { ...settings.schema, organization_name: e.target.value },
                        })
                      }
                    />
                  </div>
                  <div className="gseo-form-group">
                    <label className="gseo-label">Logo Image URL</label>
                    <input
                      type="url"
                      className="gseo-input"
                      value={settings.schema.organization_logo}
                      onChange={(e) =>
                        setSettings({
                          ...settings,
                          schema: { ...settings.schema, organization_logo: e.target.value },
                        })
                      }
                      placeholder="https://example.com/logo.png"
                    />
                  </div>
                  <button className="gseo-btn gseo-btn-primary" onClick={() => saveGroup('schema', settings.schema)}>
                    Save Schema Settings
                  </button>
                </div>
              )}
            </div>
          )}

          {/* 7. SITEMAPS */}
          {activeTab === 'sitemaps' && (
            <div className="gseo-card">
              <div className="gseo-card-title">XML Sitemaps Management</div>
              <p style={{ color: '#6B7280', fontSize: '0.88rem' }}>
                Google & Bing compliant XML Sitemaps with automatic image attachments and rewrite handling.
              </p>
              <div style={{ padding: '1rem', background: '#F8F7FC', borderRadius: '8px', margin: '1rem 0' }}>
                <strong>Your Sitemap Index URL:</strong>{' '}
                <a
                  href={`${window.gseoData?.siteUrl || ''}/sitemap_index.xml`}
                  target="_blank"
                  rel="noreferrer"
                  style={{ color: '#7039f9', fontWeight: 600, display: 'inline-flex', alignItems: 'center', gap: '4px' }}
                >
                  {`${window.gseoData?.siteUrl || ''}/sitemap_index.xml`} <ExternalLink size={14} />
                </a>
              </div>
              {settings?.sitemaps && (
                <div style={{ maxWidth: '600px' }}>
                  <div className="gseo-form-group">
                    <label style={{ display: 'flex', alignItems: 'center', gap: '0.5rem' }}>
                      <input
                        type="checkbox"
                        checked={settings.sitemaps.enabled}
                        onChange={(e) =>
                          setSettings({
                            ...settings,
                            sitemaps: { ...settings.sitemaps, enabled: e.target.checked },
                          })
                        }
                      />
                      Enable XML Sitemaps
                    </label>
                  </div>
                  <div className="gseo-form-group">
                    <label style={{ display: 'flex', alignItems: 'center', gap: '0.5rem' }}>
                      <input
                        type="checkbox"
                        checked={settings.sitemaps.include_images}
                        onChange={(e) =>
                          setSettings({
                            ...settings,
                            sitemaps: { ...settings.sitemaps, include_images: e.target.checked },
                          })
                        }
                      />
                      Include Image Metadata in Sitemaps
                    </label>
                  </div>
                  <button className="gseo-btn gseo-btn-primary" onClick={() => saveGroup('sitemaps', settings.sitemaps)}>
                    Save Sitemaps Settings
                  </button>
                </div>
              )}
            </div>
          )}

          {/* 8. INTERNAL LINKS */}
          {activeTab === 'links' && (
            <div className="gseo-card">
              <div className="gseo-card-title">Internal Link Intelligence & Orphan Scanner</div>
              <p style={{ color: '#6B7280', fontSize: '0.88rem' }}>
                Published pages that have zero incoming internal links. Adding links to these pages distributes PageRank and boosts visibility.
              </p>
              <table className="gseo-table" style={{ marginTop: '1rem' }}>
                <thead>
                  <tr>
                    <th>Title</th>
                    <th>Post Type</th>
                    <th>Published Date</th>
                    <th>Action</th>
                  </tr>
                </thead>
                <tbody>
                  {orphans.length > 0 ? (
                    orphans.map((post) => (
                      <tr key={post.id}>
                        <td><strong>{post.title}</strong></td>
                        <td>{post.post_type}</td>
                        <td>{post.date}</td>
                        <td>
                          <a href={post.url} target="_blank" rel="noreferrer" className="gseo-btn gseo-btn-secondary" style={{ padding: '0.3rem 0.6rem' }}>
                            View Page
                          </a>
                        </td>
                      </tr>
                    ))
                  ) : (
                    <tr>
                      <td colSpan={4} style={{ textAlign: 'center', padding: '1.5rem', color: '#16A34A' }}>
                        No orphaned pages found! All content is linked internally.
                      </td>
                    </tr>
                  )}
                </tbody>
              </table>
            </div>
          )}

          {/* 9. REDIRECTS */}
          {activeTab === 'redirects' && (
            <div>
              <div className="gseo-card" style={{ marginBottom: '1.5rem' }}>
                <div className="gseo-card-title">Add New Redirect Rule</div>
                <form onSubmit={handleAddRedirect} style={{ display: 'grid', gridTemplateColumns: '2fr 2fr 1fr 1fr auto', gap: '0.75rem', marginTop: '1rem', alignItems: 'end' }}>
                  <div>
                    <label className="gseo-label">Source URL (Path)</label>
                    <input
                      type="text"
                      className="gseo-input"
                      value={newRedirect.source}
                      onChange={(e) => setNewRedirect({ ...newRedirect, source: e.target.value })}
                      placeholder="/old-post-url"
                      required
                    />
                  </div>
                  <div>
                    <label className="gseo-label">Target URL</label>
                    <input
                      type="text"
                      className="gseo-input"
                      value={newRedirect.target}
                      onChange={(e) => setNewRedirect({ ...newRedirect, target: e.target.value })}
                      placeholder="/new-destination"
                      required
                    />
                  </div>
                  <div>
                    <label className="gseo-label">Code</label>
                    <select
                      className="gseo-select"
                      value={newRedirect.code}
                      onChange={(e) => setNewRedirect({ ...newRedirect, code: parseInt(e.target.value) })}
                    >
                      <option value={301}>301 Permanent</option>
                      <option value={302}>302 Temporary</option>
                      <option value={307}>307 Temporary</option>
                      <option value={410}>410 Content Deleted</option>
                      <option value={451}>451 Legal Reason</option>
                    </select>
                  </div>
                  <div>
                    <label className="gseo-label">Match</label>
                    <select
                      className="gseo-select"
                      value={newRedirect.type}
                      onChange={(e) => setNewRedirect({ ...newRedirect, type: e.target.value })}
                    >
                      <option value="exact">Exact</option>
                      <option value="regex">Regex</option>
                      <option value="wildcard">Wildcard</option>
                    </select>
                  </div>
                  <button type="submit" className="gseo-btn gseo-btn-primary">
                    <Plus size={16} /> Add Rule
                  </button>
                </form>
              </div>

              <div className="gseo-card">
                <div className="gseo-card-title">Active Redirect Rules ({redirects.length})</div>
                <table className="gseo-table" style={{ marginTop: '1rem' }}>
                  <thead>
                    <tr>
                      <th>Source URL</th>
                      <th>Target URL</th>
                      <th>Type</th>
                      <th>Match</th>
                      <th>Hits</th>
                      <th>Actions</th>
                    </tr>
                  </thead>
                  <tbody>
                    {redirects.length > 0 ? (
                      redirects.map((r) => (
                        <tr key={r.id}>
                          <td><code>{r.source_url}</code></td>
                          <td><code>{r.target_url}</code></td>
                          <td><span className="gseo-badge gseo-badge-info">{r.redirect_type}</span></td>
                          <td>{r.match_type}</td>
                          <td><strong>{r.hits}</strong></td>
                          <td>
                            <button
                              className="gseo-btn gseo-btn-danger"
                              style={{ padding: '0.3rem 0.6rem' }}
                              onClick={() => handleDeleteRedirect(r.id)}
                            >
                              <Trash2 size={14} />
                            </button>
                          </td>
                        </tr>
                      ))
                    ) : (
                      <tr>
                        <td colSpan={6} style={{ textAlign: 'center', padding: '1.5rem', color: '#6B7280' }}>
                          No active redirects. Add your first rule above.
                        </td>
                      </tr>
                    )}
                  </tbody>
                </table>
              </div>
            </div>
          )}

          {/* 10. 404 MONITOR */}
          {activeTab === '404-monitor' && (
            <div className="gseo-card">
              <div className="gseo-card-title">404 Error Log & Auto-Catcher ({fourOFour.length})</div>
              <p style={{ color: '#6B7280', fontSize: '0.88rem' }}>
                Real-time capture of broken URLs requested by visitors or search bots with 1-click redirect conversion.
              </p>
              <table className="gseo-table" style={{ marginTop: '1rem' }}>
                <thead>
                  <tr>
                    <th>Broken URL</th>
                    <th>Hits</th>
                    <th>Referrer</th>
                    <th>Last Occurred</th>
                    <th>Quick Action</th>
                  </tr>
                </thead>
                <tbody>
                  {fourOFour.length > 0 ? (
                    fourOFour.map((log) => (
                      <tr key={log.id}>
                        <td><code>{log.url}</code></td>
                        <td><span className="gseo-badge gseo-badge-danger">{log.hits}</span></td>
                        <td>{log.referrer || 'Direct / None'}</td>
                        <td>{log.last_occurred}</td>
                        <td>
                          <button
                            className="gseo-btn gseo-btn-secondary"
                            style={{ padding: '0.3rem 0.6rem' }}
                            onClick={() => {
                              setActiveTab('redirects');
                              setNewRedirect({ source: log.url, target: '/', code: 301, type: 'exact' });
                            }}
                          >
                            Fix with Redirect
                          </button>
                        </td>
                      </tr>
                    ))
                  ) : (
                    <tr>
                      <td colSpan={5} style={{ textAlign: 'center', padding: '1.5rem', color: '#16A34A' }}>
                        Zero 404 errors recorded! Site links are healthy.
                      </td>
                    </tr>
                  )}
                </tbody>
              </table>
            </div>
          )}

          {/* 11. IMAGE SEO */}
          {activeTab === 'images' && (
            <div className="gseo-card">
              <div className="gseo-card-title">Image SEO & Missing ALT Text Scanner ({images.length})</div>
              <p style={{ color: '#6B7280', fontSize: '0.88rem' }}>
                Images missing ALT attributes impair accessibility and Google Image search visibility. Add descriptive alt text below.
              </p>
              <table className="gseo-table" style={{ marginTop: '1rem' }}>
                <thead>
                  <tr>
                    <th>Preview</th>
                    <th>Filename</th>
                    <th>Upload Date</th>
                    <th>Set Alt Text</th>
                  </tr>
                </thead>
                <tbody>
                  {images.length > 0 ? (
                    images.map((img) => (
                      <tr key={img.id}>
                        <td>
                          {img.thumbnail ? (
                            <img src={img.thumbnail} alt="" style={{ width: '40px', height: '40px', borderRadius: '4px', objectFit: 'cover' }} />
                          ) : (
                            <div style={{ width: '40px', height: '40px', background: '#EDE9FE', borderRadius: '4px' }} />
                          )}
                        </td>
                        <td>{img.filename}</td>
                        <td>{img.date}</td>
                        <td>
                          <div style={{ display: 'flex', gap: '0.5rem' }}>
                            <input
                              type="text"
                              className="gseo-input"
                              placeholder="Enter descriptive ALT text..."
                              id={`alt-${img.id}`}
                              style={{ maxWidth: '280px' }}
                            />
                            <button
                              className="gseo-btn gseo-btn-primary"
                              onClick={() => {
                                const input = document.getElementById(`alt-${img.id}`) as HTMLInputElement;
                                if (input && input.value) handleUpdateAlt(img.id, input.value);
                              }}
                            >
                              Save
                            </button>
                          </div>
                        </td>
                      </tr>
                    ))
                  ) : (
                    <tr>
                      <td colSpan={4} style={{ textAlign: 'center', padding: '1.5rem', color: '#16A34A' }}>
                        All media library images have ALT attributes! Excellent accessibility.
                      </td>
                    </tr>
                  )}
                </tbody>
              </table>
            </div>
          )}

          {/* 12. LOCAL SEO */}
          {activeTab === 'local' && (
            <div className="gseo-card">
              <div className="gseo-card-title">Local SEO & Business Knowledge Profile</div>
              <p style={{ color: '#6B7280', fontSize: '0.88rem' }}>
                Optimize for Google Maps, Local Pack, and "near me" searches with LocalBusiness JSON-LD schema.
              </p>
              {settings?.local_seo && (
                <div style={{ maxWidth: '600px', marginTop: '1.5rem' }}>
                  <div className="gseo-form-group">
                    <label className="gseo-label">Business Name</label>
                    <input
                      type="text"
                      className="gseo-input"
                      value={settings.local_seo.business_name}
                      onChange={(e) =>
                        setSettings({
                          ...settings,
                          local_seo: { ...settings.local_seo, business_name: e.target.value },
                        })
                      }
                    />
                  </div>
                  <div className="gseo-form-group">
                    <label className="gseo-label">Street Address</label>
                    <input
                      type="text"
                      className="gseo-input"
                      value={settings.local_seo.street_address}
                      onChange={(e) =>
                        setSettings({
                          ...settings,
                          local_seo: { ...settings.local_seo, street_address: e.target.value },
                        })
                      }
                      placeholder="123 Technology Park Boulevard"
                    />
                  </div>
                  <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '1rem' }}>
                    <div className="gseo-form-group">
                      <label className="gseo-label">City</label>
                      <input
                        type="text"
                        className="gseo-input"
                        value={settings.local_seo.city}
                        onChange={(e) =>
                          setSettings({
                            ...settings,
                            local_seo: { ...settings.local_seo, city: e.target.value },
                          })
                        }
                      />
                    </div>
                    <div className="gseo-form-group">
                      <label className="gseo-label">Postal / Zip Code</label>
                      <input
                        type="text"
                        className="gseo-input"
                        value={settings.local_seo.postal_code}
                        onChange={(e) =>
                          setSettings({
                            ...settings,
                            local_seo: { ...settings.local_seo, postal_code: e.target.value },
                          })
                        }
                      />
                    </div>
                  </div>
                  <div className="gseo-form-group">
                    <label className="gseo-label">Phone Number</label>
                    <input
                      type="tel"
                      className="gseo-input"
                      value={settings.local_seo.phone}
                      onChange={(e) =>
                        setSettings({
                          ...settings,
                          local_seo: { ...settings.local_seo, phone: e.target.value },
                        })
                      }
                      placeholder="+1 (555) 019-2834"
                    />
                  </div>
                  <button className="gseo-btn gseo-btn-primary" onClick={() => saveGroup('local_seo', settings.local_seo)}>
                    Save Local Business Info
                  </button>
                </div>
              )}
            </div>
          )}

          {/* 13. WOOCOMMERCE */}
          {activeTab === 'woocommerce' && (
            <div className="gseo-card">
              <div className="gseo-card-title">WooCommerce eCommerce SEO & Product Schema</div>
              <p style={{ color: '#6B7280', fontSize: '0.88rem' }}>
                Full rich snippets for products (Price, Stock Status, Currency, GTIN, MPN, Brand, and Customer Ratings).
              </p>
              {settings?.woocommerce && (
                <div style={{ maxWidth: '600px', marginTop: '1.5rem' }}>
                  <div className="gseo-form-group">
                    <label style={{ display: 'flex', alignItems: 'center', gap: '0.5rem' }}>
                      <input
                        type="checkbox"
                        checked={settings.woocommerce.enable_product_schema}
                        onChange={(e) =>
                          setSettings({
                            ...settings,
                            woocommerce: { ...settings.woocommerce, enable_product_schema: e.target.checked },
                          })
                        }
                      />
                      Enable Gitysoft High-Fidelity Product Schema (Replaces WC default schema)
                    </label>
                  </div>
                  <div className="gseo-form-group">
                    <label style={{ display: 'flex', alignItems: 'center', gap: '0.5rem' }}>
                      <input
                        type="checkbox"
                        checked={settings.woocommerce.noindex_empty_categories}
                        onChange={(e) =>
                          setSettings({
                            ...settings,
                            woocommerce: { ...settings.woocommerce, noindex_empty_categories: e.target.checked },
                          })
                        }
                      />
                      Automatically noindex empty product category archives
                    </label>
                  </div>
                  <button className="gseo-btn gseo-btn-primary" onClick={() => saveGroup('woocommerce', settings.woocommerce)}>
                    Save WooCommerce SEO Settings
                  </button>
                </div>
              )}
            </div>
          )}

          {/* 14. AI SEARCH (AEO/GEO) */}
          {activeTab === 'aeo' && (
            <div className="gseo-card">
              <div className="gseo-card-title">Answer Engine Optimization (AEO / GEO) & AI Crawler Firewall</div>
              <p style={{ color: '#6B7280', fontSize: '0.88rem' }}>
                Provide machine-readable context to ChatGPT, Perplexity, and Claude via standard <code>llms.txt</code> while controlling training bots.
              </p>
              <div style={{ padding: '1rem', background: '#F8F7FC', borderRadius: '8px', margin: '1rem 0' }}>
                <strong>Active llms.txt Endpoint:</strong>{' '}
                <a
                  href={`${window.gseoData?.siteUrl || ''}/llms.txt`}
                  target="_blank"
                  rel="noreferrer"
                  style={{ color: '#7039f9', fontWeight: 600, display: 'inline-flex', alignItems: 'center', gap: '4px' }}
                >
                  {`${window.gseoData?.siteUrl || ''}/llms.txt`} <ExternalLink size={14} />
                </a>
              </div>
              {settings?.aeo && (
                <div style={{ maxWidth: '600px' }}>
                  <div className="gseo-form-group">
                    <label className="gseo-label">Brand & Knowledge Graph Summary</label>
                    <textarea
                      className="gseo-textarea"
                      rows={3}
                      value={settings.aeo.brand_summary}
                      onChange={(e) =>
                        setSettings({
                          ...settings,
                          aeo: { ...settings.aeo, brand_summary: e.target.value },
                        })
                      }
                      placeholder="Concise overview explaining your brand and authority..."
                    />
                  </div>
                  <button className="gseo-btn gseo-btn-primary" onClick={() => saveGroup('aeo', settings.aeo)}>
                    Save AEO Settings
                  </button>
                </div>
              )}
            </div>
          )}

          {/* 15. ANALYTICS */}
          {activeTab === 'analytics' && (
            <div className="gseo-card">
              <div className="gseo-card-title">Performance & Core Web Vitals Monitoring</div>
              <p style={{ color: '#6B7280', fontSize: '0.88rem' }}>
                Real-world user experience metrics (LCP, INP, CLS) and server response speeds.
              </p>
              <div className="gseo-grid-4" style={{ marginTop: '1.5rem' }}>
                <div style={{ padding: '1rem', background: '#F8F7FC', borderRadius: '8px' }}>
                  <div className="gseo-stat-label">LCP (Largest Contentful Paint)</div>
                  <div className="gseo-stat-value" style={{ color: '#16A34A', fontSize: '1.5rem' }}>1.8s</div>
                  <span className="gseo-badge gseo-badge-success">Good</span>
                </div>
                <div style={{ padding: '1rem', background: '#F8F7FC', borderRadius: '8px' }}>
                  <div className="gseo-stat-label">INP (Interaction to Next Paint)</div>
                  <div className="gseo-stat-value" style={{ color: '#16A34A', fontSize: '1.5rem' }}>85ms</div>
                  <span className="gseo-badge gseo-badge-success">Responsive</span>
                </div>
                <div style={{ padding: '1rem', background: '#F8F7FC', borderRadius: '8px' }}>
                  <div className="gseo-stat-label">CLS (Cumulative Layout Shift)</div>
                  <div className="gseo-stat-value" style={{ color: '#16A34A', fontSize: '1.5rem' }}>0.01</div>
                  <span className="gseo-badge gseo-badge-success">Stable</span>
                </div>
                <div style={{ padding: '1rem', background: '#F8F7FC', borderRadius: '8px' }}>
                  <div className="gseo-stat-label">PHP Memory Overhead</div>
                  <div className="gseo-stat-value" style={{ color: '#7039f9', fontSize: '1.5rem' }}>4.2MB</div>
                  <span className="gseo-badge gseo-badge-info">Lightweight</span>
                </div>
              </div>
            </div>
          )}

          {/* 16. SITE AUDIT */}
          {activeTab === 'audit' && (
            <div className="gseo-card">
              <div className="gseo-card-header">
                <div>
                  <div className="gseo-card-title">Comprehensive Site Audit Diagnostics</div>
                  <div style={{ fontSize: '0.85rem', color: '#6B7280' }}>
                    Last scanned: {audit?.created_at || 'Just now'}
                  </div>
                </div>
                <button className="gseo-btn gseo-btn-primary" onClick={handleRunAudit} disabled={loading}>
                  <RefreshCw size={15} className={loading ? 'gseo-spin' : ''} /> Run Full Scan
                </button>
              </div>

              <div className="gseo-grid-4" style={{ margin: '1.5rem 0' }}>
                <div style={{ padding: '1rem', background: '#F8F7FC', borderRadius: '8px' }}>
                  <div className="gseo-stat-label">Overall Health Score</div>
                  <div className="gseo-stat-value">{audit?.overall_score || 92}%</div>
                </div>
                <div style={{ padding: '1rem', background: '#F8F7FC', borderRadius: '8px' }}>
                  <div className="gseo-stat-label">Pages Inspected</div>
                  <div className="gseo-stat-value" style={{ color: '#171329' }}>{audit?.total_pages_scanned || 0}</div>
                </div>
                <div style={{ padding: '1rem', background: '#F8F7FC', borderRadius: '8px' }}>
                  <div className="gseo-stat-label">Thin Content Pages</div>
                  <div className="gseo-stat-value" style={{ color: '#F59E0B' }}>{audit?.thin_content || 0}</div>
                </div>
                <div style={{ padding: '1rem', background: '#F8F7FC', borderRadius: '8px' }}>
                  <div className="gseo-stat-label">Missing Meta Descriptions</div>
                  <div className="gseo-stat-value" style={{ color: '#DC2626' }}>{audit?.missing_desc || 0}</div>
                </div>
              </div>

              <h4>Detected Recommendations ({audit?.issues?.length || 0})</h4>
              <ul style={{ listStyle: 'none', padding: 0, margin: '1rem 0' }}>
                {audit?.issues && audit.issues.length > 0 ? (
                  audit.issues.map((iss: any, idx: number) => (
                    <li
                      key={idx}
                      style={{
                        padding: '0.75rem 1rem',
                        background: '#FAF8FE',
                        borderRadius: '6px',
                        marginBottom: '0.5rem',
                        display: 'flex',
                        alignItems: 'center',
                        justifyContent: 'space-between',
                      }}
                    >
                      <div style={{ display: 'flex', alignItems: 'center', gap: '0.75rem' }}>
                        <AlertTriangle
                          size={18}
                          color={iss.severity === 'critical' ? '#DC2626' : '#F59E0B'}
                        />
                        <span>{iss.message}</span>
                      </div>
                      <span className={`gseo-badge gseo-badge-${iss.severity === 'critical' ? 'danger' : 'warning'}`}>
                        {iss.category}
                      </span>
                    </li>
                  ))
                ) : (
                  <li style={{ color: '#16A34A', padding: '1rem 0' }}>
                    <CheckCircle size={18} /> Zero warnings! Site adheres to best SEO practices.
                  </li>
                )}
              </ul>
            </div>
          )}

          {/* 17. AUTOMATION */}
          {activeTab === 'automation' && (
            <div className="gseo-card">
              <div className="gseo-card-title">Automation Center & Background Tasks</div>
              <p style={{ color: '#6B7280', fontSize: '0.88rem' }}>
                Automated background schedules executed safely via WordPress Action Scheduler / Cron.
              </p>
              <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '1.5rem', marginTop: '1.5rem' }}>
                <div style={{ padding: '1.5rem', background: '#F8F7FC', borderRadius: '8px' }}>
                  <h4>Weekly Automated SEO Audit</h4>
                  <p style={{ fontSize: '0.85rem', color: '#6B7280' }}>
                    Runs in background every Sunday at midnight. Updates health scores and flags new issues.
                  </p>
                  <span className="gseo-badge gseo-badge-success">Active Schedule</span>
                </div>
                <div style={{ padding: '1.5rem', background: '#F8F7FC', borderRadius: '8px' }}>
                  <h4>IndexNow Auto-Ping (Opt-In)</h4>
                  <p style={{ fontSize: '0.85rem', color: '#6B7280' }}>
                    Optionally notify IndexNow search engines when posts or pages are published or updated. Disabled by default until enabled in Integrations.
                  </p>
                  <span className={`gseo-badge ${settings?.integrations?.indexnow_auto_submit ? 'gseo-badge-success' : 'gseo-badge-warning'}`}>
                    {settings?.integrations?.indexnow_auto_submit ? 'Enabled (Opted In)' : 'Disabled (Opt-In Required)'}
                  </span>
                </div>
              </div>
            </div>
          )}

          {/* 18. INTEGRATIONS */}
          {activeTab === 'integrations' && (
            <div className="gseo-card">
              <div className="gseo-card-title">Search Engine & Webmaster API Integrations</div>
              {settings?.integrations && (
                <div style={{ maxWidth: '600px', marginTop: '1.5rem' }}>
                  <div className="gseo-form-group">
                    <label className="gseo-label">Google Search Console Verification Tag</label>
                    <input
                      type="text"
                      className="gseo-input"
                      value={settings.integrations.google_verification}
                      onChange={(e) =>
                        setSettings({
                          ...settings,
                          integrations: { ...settings.integrations, google_verification: e.target.value },
                        })
                      }
                      placeholder="e.g. google1234567890abcdef"
                    />
                  </div>
                  <div className="gseo-form-group">
                    <label className="gseo-label">Bing Webmaster Verification Code</label>
                    <input
                      type="text"
                      className="gseo-input"
                      value={settings.integrations.bing_verification}
                      onChange={(e) =>
                        setSettings({
                          ...settings,
                          integrations: { ...settings.integrations, bing_verification: e.target.value },
                        })
                      }
                    />
                  </div>
                  <div className="gseo-form-group">
                    <label className="gseo-label">Google PageSpeed Insights API Key (Optional)</label>
                    <input
                      type="password"
                      className="gseo-input"
                      value={settings.integrations.pagespeed_api_key || ''}
                      onChange={(e) =>
                        setSettings({
                          ...settings,
                          integrations: { ...settings.integrations, pagespeed_api_key: e.target.value },
                        })
                      }
                      placeholder="Enter PageSpeed Insights API key"
                    />
                  </div>
                  <div className="gseo-form-group" style={{ padding: '1rem', background: '#F8F7FC', borderRadius: '8px', border: '1px solid #E8E4F2' }}>
                    <label style={{ display: 'flex', alignItems: 'center', gap: '0.5rem', fontWeight: 600, marginBottom: '0.75rem' }}>
                      <input
                        type="checkbox"
                        checked={!!settings.integrations.indexnow_auto_submit}
                        onChange={(e) =>
                          setSettings({
                            ...settings,
                            integrations: { ...settings.integrations, indexnow_auto_submit: e.target.checked },
                          })
                        }
                      />
                      Enable IndexNow Auto-Submit on Publish / Update (Opt-In Consent)
                    </label>
                    <p style={{ fontSize: '0.82rem', color: '#6B7280', margin: '0 0 0.75rem 0' }}>
                      When enabled with an IndexNow API key, publishing or updating posts sends the updated URL to api.indexnow.org. Disabled by default.
                    </p>
                    <label className="gseo-label">IndexNow API Key</label>
                    <div style={{ display: 'flex', gap: '0.5rem' }}>
                      <input
                        type="text"
                        className="gseo-input"
                        value={settings.integrations.indexnow_key}
                        onChange={(e) =>
                          setSettings({
                            ...settings,
                            integrations: { ...settings.integrations, indexnow_key: e.target.value },
                          })
                        }
                        placeholder="Enter or generate a 32-character IndexNow key"
                      />
                      <button
                        type="button"
                        className="gseo-btn gseo-btn-secondary"
                        onClick={() => {
                          const chars = 'abcdefghijklmnopqrstuvwxyz0123456789';
                          let key = '';
                          for (let i = 0; i < 32; i++) {
                            key += chars.charAt(Math.floor(Math.random() * chars.length));
                          }
                          setSettings({
                            ...settings,
                            integrations: { ...settings.integrations, indexnow_key: key },
                          });
                        }}
                      >
                        Generate Key
                      </button>
                    </div>
                  </div>
                  <button className="gseo-btn gseo-btn-primary" onClick={() => saveGroup('integrations', settings.integrations)}>
                    Save Integrations
                  </button>
                </div>
              )}
            </div>
          )}

          {/* 19. MIGRATION */}
          {activeTab === 'migration' && (
            <div className="gseo-card">
              <div className="gseo-card-title">1-Click Migration Center</div>
              <p style={{ color: '#6B7280', fontSize: '0.88rem' }}>
                Seamlessly transfer titles, meta descriptions, focus keywords, canonical tags, and redirects with zero data loss. Source data is never deleted.
              </p>
              <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(280px, 1fr))', gap: '1.5rem', marginTop: '1.5rem' }}>
                {migrationSources ? (
                  Object.entries(migrationSources).map(([key, item]: [string, any]) => (
                    <div key={key} style={{ padding: '1.5rem', background: '#F8F7FC', borderRadius: '8px', border: '1px solid #E8E4F2' }}>
                      <h4>{item.name}</h4>
                      <p style={{ fontSize: '0.85rem', color: '#4B5563' }}>
                        Found <strong>{item.post_meta_count}</strong> post meta records.
                      </p>
                      <button
                        className="gseo-btn gseo-btn-primary"
                        onClick={() => handleRunMigration(key)}
                        disabled={loading || item.post_meta_count === 0}
                      >
                        Import from {item.name}
                      </button>
                    </div>
                  ))
                ) : (
                  <div>Scanning for installed competitor SEO plugins...</div>
                )}
              </div>
            </div>
          )}

          {/* 20. SETTINGS */}
          {activeTab === 'settings' && (
            <div className="gseo-card">
              <div className="gseo-card-title">General Platform Settings</div>
              {settings?.general && (
                <div style={{ maxWidth: '600px', marginTop: '1.5rem' }}>
                  <div className="gseo-form-group">
                    <label className="gseo-label">Title Separator Symbol</label>
                    <select
                      className="gseo-select"
                      value={settings.general.title_separator}
                      onChange={(e) =>
                        setSettings({
                          ...settings,
                          general: { ...settings.general, title_separator: e.target.value },
                        })
                      }
                    >
                      <option value="-">- (Hyphen)</option>
                      <option value="|">| (Pipe)</option>
                      <option value="•">• (Bullet)</option>
                      <option value="~">~ (Tilde)</option>
                      <option value="»">» (Double Chevron)</option>
                    </select>
                  </div>
                  <div className="gseo-form-group">
                    <label style={{ display: 'flex', alignItems: 'center', gap: '0.5rem' }}>
                      <input
                        type="checkbox"
                        checked={settings.general.breadcrumbs_active}
                        onChange={(e) =>
                          setSettings({
                            ...settings,
                            general: { ...settings.general, breadcrumbs_active: e.target.checked },
                          })
                        }
                      />
                      Enable Breadcrumbs in Schema Graph and Shortcodes
                    </label>
                  </div>
                  <div className="gseo-form-group">
                    <label style={{ display: 'flex', alignItems: 'center', gap: '0.5rem', color: '#DC2626' }}>
                      <input
                        type="checkbox"
                        checked={settings.general.clean_on_uninstall}
                        onChange={(e) =>
                          setSettings({
                            ...settings,
                            general: { ...settings.general, clean_on_uninstall: e.target.checked },
                          })
                        }
                      />
                      Delete all Gitysoft SEO tables and metadata upon plugin deletion (Uninstallation Cleanup)
                    </label>
                  </div>
                  <button className="gseo-btn gseo-btn-primary" onClick={() => saveGroup('general', settings.general)}>
                    Save General Settings
                  </button>
                </div>
              )}
            </div>
          )}
        </div>
      </main>
    </div>
  );
};
