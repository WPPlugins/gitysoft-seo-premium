import React from 'react';
import {
  LayoutDashboard,
  Search,
  Sparkles,
  KeyRound,
  FileText,
  Globe,
  Network,
  Compass,
  Link2,
  ArrowRightLeft,
  AlertOctagon,
  Image as ImageIcon,
  MapPin,
  ShoppingBag,
  Bot,
  BarChart3,
  ShieldCheck,
  Zap,
  Layers,
  ArrowDownToLine,
  Sliders
} from 'lucide-react';

interface SidebarProps {
  activeTab: string;
  setActiveTab: (tab: string) => void;
}

export const Sidebar: React.FC<SidebarProps> = ({ activeTab, setActiveTab }) => {
  const navSections = [
    {
      group: 'Core Platform',
      items: [
        { id: 'overview', label: 'Overview', icon: LayoutDashboard },
        { id: 'analysis', label: 'SEO Analysis', icon: Search },
        { id: 'ai-seo', label: 'AI SEO Studio', icon: Sparkles },
        { id: 'keywords', label: 'Keywords', icon: KeyRound },
        { id: 'content', label: 'Content Optimization', icon: FileText },
        { id: 'offpage', label: 'Off-Page SEO', icon: Globe },
      ],
    },
    {
      group: 'Technical & Structure',
      items: [
        { id: 'schema', label: 'Schema Graph', icon: Network },
        { id: 'sitemaps', label: 'XML Sitemaps', icon: Compass },
        { id: 'links', label: 'Internal Links', icon: Link2 },
        { id: 'redirects', label: 'Redirects', icon: ArrowRightLeft },
        { id: '404-monitor', label: '404 Monitor', icon: AlertOctagon },
        { id: 'images', label: 'Image SEO', icon: ImageIcon },
      ],
    },
    {
      group: 'Specialized SEO',
      items: [
        { id: 'local', label: 'Local SEO', icon: MapPin },
        { id: 'woocommerce', label: 'WooCommerce', icon: ShoppingBag },
        { id: 'aeo', label: 'AI Search (AEO)', icon: Bot },
        { id: 'analytics', label: 'Analytics', icon: BarChart3 },
        { id: 'audit', label: 'Site Audit', icon: ShieldCheck },
      ],
    },
    {
      group: 'Operations',
      items: [
        { id: 'automation', label: 'Automation', icon: Zap },
        { id: 'integrations', label: 'Integrations', icon: Layers },
        { id: 'migration', label: 'Migration Center', icon: ArrowDownToLine },
        { id: 'settings', label: 'Settings', icon: Sliders },
      ],
    },
  ];

  return (
    <aside className="gseo-sidebar">
      <div className="gseo-brand">
        <div className="gseo-brand-icon">G</div>
        <div>
          <div className="gseo-brand-title">Gitysoft SEO</div>
          <div className="gseo-brand-tag">Premium Edition</div>
        </div>
      </div>

      <div className="gseo-nav">
        {navSections.map((section, idx) => (
          <div key={idx}>
            <div className="gseo-nav-group-title">{section.group}</div>
            {section.items.map((item) => {
              const Icon = item.icon;
              const isActive = activeTab === item.id;
              return (
                <div
                  key={item.id}
                  className={`gseo-nav-item ${isActive ? 'active' : ''}`}
                  onClick={() => {
                    setActiveTab(item.id);
                    window.location.hash = `/${item.id}`;
                    if (window.history && window.history.pushState) {
                      const newPage = item.id === 'overview' ? 'gitysoft-seo' : `gitysoft-seo-${item.id}`;
                      const newUrl = `${window.location.pathname}?page=${newPage}`;
                      window.history.pushState(null, '', newUrl);
                    }
                  }}
                >
                  <Icon size={17} />
                  <span>{item.label}</span>
                </div>
              );
            })}
          </div>
        ))}
      </div>
    </aside>
  );
};
