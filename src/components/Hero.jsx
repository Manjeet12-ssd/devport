import { Link } from 'react-router-dom';
import { motion } from 'framer-motion';
import { ArrowRight, Mail, Sparkles, Terminal } from 'lucide-react';
import { profile } from '../data/portfolioData';
import { useSiteSettings } from '../context/SiteSettingsContext';
import { buttonMotion, hoverLift, smoothEase } from './MotionPrimitives';

const MotionLink = motion.create(Link);

const heroContainer = {
  hidden: { opacity: 0 },
  show: {
    opacity: 1,
    transition: { staggerChildren: 0.08, delayChildren: 0.04 },
  },
};

const heroItem = {
  hidden: { opacity: 0, y: 18 },
  show: {
    opacity: 1,
    y: 0,
    transition: { duration: 0.72, ease: smoothEase },
  },
};

export default function Hero() {
  const { settings, skills } = useSiteSettings();

  return (
    <section id="top" className="hero">
      <div className="container hero-grid">
        <motion.div variants={heroContainer} initial="hidden" animate="show">
          <motion.div variants={heroItem} className="status-pill">
            <span className="status-dot" />
            <span>{settings.availability}</span>
          </motion.div>

          <motion.h1 variants={heroItem} className="hero-title">
            Hi, I&apos;m {settings.name}.
            <br />
            <span className="gradient-text">{settings.role}</span>
          </motion.h1>

          <motion.p variants={heroItem} className="hero-lead">
            {settings.tagline}
          </motion.p>

          <motion.div variants={heroItem} className="hero-actions">
            <MotionLink to="/projects" className="btn btn-primary" {...buttonMotion}>
              View My Work
              <ArrowRight size={17} />
            </MotionLink>
            <MotionLink to="/contact" className="btn btn-secondary" {...buttonMotion}>
              <Mail size={17} />
              Get in Touch
            </MotionLink>
          </motion.div>

          {settings.showHeroStats !== false && (
            <motion.div variants={heroItem} className="hero-stats">
              <div>
                <div className="stat-value">{settings.yearsExperience}</div>
                <div className="stat-label">Years Building Web Apps</div>
              </div>
              <div>
                <div className="stat-value">{settings.projectsDelivered}</div>
                <div className="stat-label">Projects & Modules Shipped</div>
              </div>
              <div>
                <div className="stat-value">{skills.length}+</div>
                <div className="stat-label">Core Web Technologies</div>
              </div>
            </motion.div>
          )}
        </motion.div>

        <motion.div
          className="hero-visual-stack"
          initial={{ opacity: 0, y: 22, scale: 0.98 }}
          animate={{ opacity: 1, y: 0, scale: 1 }}
          transition={{ duration: 0.8, delay: 0.14, ease: smoothEase }}
        >
          <motion.div className="workspace-frame" whileHover={hoverLift}>
            <img
              src={profile.workspaceImage}
              alt="Full-stack web developer dual-monitor coding workspace"
              className="workspace-img"
            />
            <div className="workspace-overlay">
              <span className="workspace-badge">
                <Sparkles size={13} />
                Full-Stack Studio
              </span>
              <span className="workspace-badge">React · Laravel · Node · SQL</span>
            </div>
          </motion.div>

          <motion.div
            className="code-card"
            aria-label="Developer profile summary in code"
            whileHover={hoverLift}
          >
            <div className="code-card-header">
              <div className="window-dots" aria-hidden="true">
                <span className="dot-red" />
                <span className="dot-yellow" />
                <span className="dot-green" />
              </div>
              <span className="code-filename">
                <Terminal size={13} style={{ verticalAlign: 'middle', marginRight: '6px' }} />
                developer.config.js
              </span>
            </div>

            <pre className="code-body">
              <code>
                <span className="tok-keyword">const</span>{' '}
                <span className="tok-var">stack</span> = {'{\n'}
                {'  '}
                <span className="tok-prop">frontend</span>: [
                <span className="tok-str">&apos;HTML&apos;</span>,{' '}
                <span className="tok-str">&apos;CSS&apos;</span>,{' '}
                <span className="tok-str">&apos;JS&apos;</span>,{' '}
                <span className="tok-str">&apos;React&apos;</span>,{' '}
                <span className="tok-str">&apos;Vue&apos;</span>,{' '}
                <span className="tok-str">&apos;jQuery&apos;</span>,{' '}
                <span className="tok-str">&apos;AJAX&apos;</span>],{'\n'}
                {'  '}
                <span className="tok-prop">backend</span>: [
                <span className="tok-str">&apos;PHP&apos;</span>,{' '}
                <span className="tok-str">&apos;Laravel&apos;</span>,{' '}
                <span className="tok-str">&apos;Node.js&apos;</span>,{' '}
                <span className="tok-str">&apos;Express.js&apos;</span>],{'\n'}
                {'  '}
                <span className="tok-prop">databases</span>: [
                <span className="tok-str">&apos;MySQL&apos;</span>,{' '}
                <span className="tok-str">&apos;PostgreSQL&apos;</span>]{'\n};'}
              </code>
            </pre>
          </motion.div>
        </motion.div>
      </div>
    </section>
  );
}
