import { useEffect, useState } from 'react';
import { Route, Routes, useLocation } from 'react-router-dom';
import { AnimatePresence, MotionConfig, motion } from 'framer-motion';
import Footer from './components/Footer';
import Navbar from './components/Navbar';
import ParticleField from './components/ParticleField';
import { SiteSettingsProvider, useSiteSettings } from './context/SiteSettingsContext';
import AboutPage from './pages/AboutPage';
import ContactPage from './pages/ContactPage';
import HomePage from './pages/HomePage';
import NotFoundPage from './pages/NotFoundPage';
import ProjectDetailPage from './pages/ProjectDetailPage';
import ProjectsPage from './pages/ProjectsPage';
import SkillsPage from './pages/SkillsPage';
import { smoothScrollTo } from './utils/scroll';

function AppShell() {
  const location = useLocation();
  const { settings, loaded } = useSiteSettings();

  const [theme, setTheme] = useState(() => {
    const saved = localStorage.getItem('devport-theme');
    return saved === 'light' || saved === 'dark' ? saved : 'dark';
  });

  useEffect(() => {
    if (!loaded) return;
    const saved = localStorage.getItem('devport-theme');
    if (!saved && (settings.defaultTheme === 'light' || settings.defaultTheme === 'dark')) {
      setTheme(settings.defaultTheme);
    }
  }, [loaded, settings.defaultTheme]);

  useEffect(() => {
    document.documentElement.setAttribute('data-theme', theme);
    localStorage.setItem('devport-theme', theme);
  }, [theme]);

  useEffect(() => {
    smoothScrollTo('#top');
  }, [location.pathname]);

  const toggleTheme = () => {
    setTheme((prev) => (prev === 'dark' ? 'light' : 'dark'));
  };

  return (
    <MotionConfig reducedMotion="user">
      <div className="app-shell">
        {settings.showParticles !== false && <ParticleField theme={theme} />}
        <motion.div
          className="bg-glow"
          aria-hidden="true"
          animate={{ scale: [1, 1.05, 1], opacity: [0.85, 1, 0.85] }}
          transition={{ duration: 14, repeat: Infinity, ease: 'easeInOut' }}
        />
        <Navbar theme={theme} onToggleTheme={toggleTheme} />
        <main className="app-main">
          <AnimatePresence mode="wait">
            <Routes location={location} key={location.pathname}>
              <Route path="/" element={<HomePage />} />
              <Route path="/about" element={<AboutPage />} />
              <Route path="/skills" element={<SkillsPage />} />
              <Route path="/projects" element={<ProjectsPage />} />
              <Route path="/projects/:id" element={<ProjectDetailPage />} />
              <Route path="/contact" element={<ContactPage />} />
              <Route path="*" element={<NotFoundPage />} />
            </Routes>
          </AnimatePresence>
        </main>
        <Footer />
      </div>
    </MotionConfig>
  );
}

export default function App() {
  return (
    <SiteSettingsProvider>
      <AppShell />
    </SiteSettingsProvider>
  );
}
