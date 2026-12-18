import { Link, useLocation, useNavigate } from 'react-router-dom';
import { motion } from 'framer-motion';
import { ArrowLeft, Compass, Home, Layers, Terminal } from 'lucide-react';
import { PageTransition, buttonMotion, smoothEase } from '../components/MotionPrimitives';

const MotionLink = motion.create(Link);

export default function NotFoundPage() {
  const location = useLocation();
  const navigate = useNavigate();

  return (
    <PageTransition>
      <section className="page-section not-found-section">
        <div className="container">
          <motion.div
            className="card not-found-card"
            initial={{ opacity: 0, y: 20, scale: 0.98 }}
            animate={{ opacity: 1, y: 0, scale: 1 }}
            transition={{ duration: 0.6, ease: smoothEase }}
          >
            <div className="not-found-orbit-wrap" aria-hidden="true">
              <motion.div
                className="not-found-ring"
                animate={{ rotate: 360 }}
                transition={{ duration: 18, repeat: Infinity, ease: 'linear' }}
              />
              <motion.div
                className="not-found-ring not-found-ring-inner"
                animate={{ rotate: -360 }}
                transition={{ duration: 12, repeat: Infinity, ease: 'linear' }}
              />
              <motion.div
                className="not-found-badge"
                animate={{ y: [0, -6, 0] }}
                transition={{ duration: 3.4, repeat: Infinity, ease: 'easeInOut' }}
              >
                <Compass size={32} />
              </motion.div>
            </div>

            <motion.div
              className="not-found-code gradient-text"
              initial={{ scale: 0.88, opacity: 0 }}
              animate={{ scale: 1, opacity: 1 }}
              transition={{ duration: 0.55, delay: 0.08, ease: smoothEase }}
            >
              404
            </motion.div>

            <h1 className="section-title" style={{ marginBottom: '0.6rem' }}>
              Page not found
            </h1>
            <p className="section-subtitle" style={{ maxWidth: '520px', margin: '0 auto 1.5rem' }}>
              The route you tried to visit doesn&apos;t exist or may have moved. Use the links below
              to jump back into the portfolio.
            </p>

            <motion.div
              className="code-card not-found-terminal"
              initial={{ opacity: 0, y: 12 }}
              animate={{ opacity: 1, y: 0 }}
              transition={{ duration: 0.5, delay: 0.16, ease: smoothEase }}
            >
              <div className="code-card-header">
                <div className="window-dots" aria-hidden="true">
                  <span className="dot-red" />
                  <span className="dot-yellow" />
                  <span className="dot-green" />
                </div>
                <span className="code-filename">
                  <Terminal size={13} style={{ verticalAlign: 'middle', marginRight: '6px' }} />
                  router.log
                </span>
              </div>
              <pre className="code-body" style={{ textAlign: 'left' }}>
                <code>
                  <span className="tok-keyword">GET</span>{' '}
                  <span className="tok-str">&apos;{location.pathname}&apos;</span>
                  {'\n'}
                  <span className="tok-prop">status</span>:{' '}
                  <span className="tok-var">404</span> —{' '}
                  <span className="tok-str">&apos;Route not matched in DevPort SPA&apos;</span>
                </code>
              </pre>
            </motion.div>

            <div className="not-found-actions">
              <MotionLink to="/" className="btn btn-primary" {...buttonMotion}>
                <Home size={16} />
                Back to Home
              </MotionLink>
              <MotionLink to="/projects" className="btn btn-secondary" {...buttonMotion}>
                <Layers size={16} />
                View Projects
              </MotionLink>
              <motion.button
                type="button"
                className="btn btn-secondary"
                onClick={() => navigate(-1)}
                {...buttonMotion}
              >
                <ArrowLeft size={16} />
                Go Back
              </motion.button>
            </div>
          </motion.div>
        </div>
      </section>
    </PageTransition>
  );
}
