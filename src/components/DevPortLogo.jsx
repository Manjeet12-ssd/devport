import { useId } from 'react';
import { motion } from 'framer-motion';
import { useSiteSettings } from '../context/SiteSettingsContext';

export default function DevPortLogo({ compact = false, showTag = true }) {
  const { settings } = useSiteSettings();
  const brandText = (settings?.brand || 'DevPort').trim();
  const hasDevPortSplit = brandText.toLowerCase() === 'devport';
  const uid = useId().replace(/:/g, '');
  const gradBg = `devport-grad-bg-${uid}`;
  const gradSlash = `devport-grad-slash-${uid}`;

  return (
    <span className={`brand-lockup ${compact ? 'brand-lockup-compact' : ''}`}>
      <motion.span
        className="brand-mark-svg"
        whileHover={{ rotate: 6, scale: 1.08 }}
        whileTap={{ scale: 0.94 }}
        transition={{ type: 'spring', stiffness: 340, damping: 18 }}
      >
        <svg
          width={compact ? 30 : 36}
          height={compact ? 30 : 36}
          viewBox="0 0 64 64"
          fill="none"
          aria-hidden="true"
        >
          <defs>
            <linearGradient id={gradBg} x1="6" y1="6" x2="58" y2="58" gradientUnits="userSpaceOnUse">
              <stop offset="0%" stopColor="#6366f1" />
              <stop offset="100%" stopColor="#2dd4bf" />
            </linearGradient>
            <linearGradient
              id={gradSlash}
              x1="28"
              y1="18"
              x2="36"
              y2="46"
              gradientUnits="userSpaceOnUse"
            >
              <stop offset="0%" stopColor="#2dd4bf" />
              <stop offset="100%" stopColor="#818cf8" />
            </linearGradient>
          </defs>
          <rect x="2" y="2" width="60" height="60" rx="16" fill={`url(#${gradBg})`} />
          <rect x="5" y="5" width="54" height="54" rx="13" fill="#070b14" />
          <path
            d="M23 23L14 32L23 41"
            stroke="#f1f5f9"
            strokeWidth="4.2"
            strokeLinecap="round"
            strokeLinejoin="round"
          />
          <path
            d="M41 23L50 32L41 41"
            stroke="#f1f5f9"
            strokeWidth="4.2"
            strokeLinecap="round"
            strokeLinejoin="round"
          />
          <path
            d="M35.5 20L28.5 44"
            stroke={`url(#${gradSlash})`}
            strokeWidth="4.2"
            strokeLinecap="round"
          />
        </svg>
      </motion.span>

      <span className="brand-wordmark">
        {hasDevPortSplit ? (
          <>
            Dev<span className="brand-accent">Port</span>
          </>
        ) : (
          brandText
        )}
      </span>

      {showTag && !compact && <span className="brand-dev-tag">&lt;/&gt;</span>}
    </span>
  );
}
