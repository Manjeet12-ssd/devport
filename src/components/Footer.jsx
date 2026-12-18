import { Link } from 'react-router-dom';
import { motion } from 'framer-motion';
import { ArrowUp } from 'lucide-react';
import { useSiteSettings } from '../context/SiteSettingsContext';
import { smoothScrollTo } from '../utils/scroll';
import DevPortLogo from './DevPortLogo';
import { buttonMotion } from './MotionPrimitives';

export default function Footer() {
  const { settings } = useSiteSettings();
  const year = new Date().getFullYear();

  return (
    <footer className="footer">
      <div className="container footer-inner">
        <div className="footer-brand-wrap">
          <Link to="/" className="brand" aria-label="DevPort Home">
            <DevPortLogo compact showTag={false} />
          </Link>
          <span>
            · {settings.name} ({settings.role}) · &copy; {year}
          </span>
        </div>

        <div className="footer-links">
          <Link to="/">Home</Link>
          <Link to="/about">About</Link>
          <Link to="/skills">Skills</Link>
          <Link to="/projects">Projects</Link>
          <Link to="/contact">Contact</Link>
        </div>

        <motion.button
          type="button"
          className="btn btn-secondary btn-sm"
          {...buttonMotion}
          onClick={() => smoothScrollTo('#top')}
        >
          <ArrowUp size={15} />
          Back to top
        </motion.button>
      </div>
    </footer>
  );
}
