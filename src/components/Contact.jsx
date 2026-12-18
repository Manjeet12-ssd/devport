import { useEffect, useState } from 'react';
import { AnimatePresence, motion } from 'framer-motion';
import { Check, Copy, Github, Linkedin, Loader2, Mail, MapPin, Send } from 'lucide-react';
import { projectTypes } from '../data/portfolioData';
import { apiBase, useSiteSettings } from '../context/SiteSettingsContext';
import { Reveal, buttonMotion, smoothEase } from './MotionPrimitives';

const initialForm = {
  name: '',
  email: '',
  projectType: projectTypes[0],
  message: '',
  website: '', // Honeypot field
};

export default function Contact() {
  const { settings } = useSiteSettings();
  const [formState, setFormState] = useState(initialForm);
  const [csrfToken, setCsrfToken] = useState('');
  const [errors, setErrors] = useState({});
  const [isSending, setIsSending] = useState(false);
  const [serverError, setServerError] = useState('');
  const [submittedData, setSubmittedData] = useState(null);
  const [copied, setCopied] = useState(false);

  const fetchCsrfToken = async () => {
    try {
      const res = await fetch(`${apiBase}/csrf.php`, { credentials: 'same-origin' });
      if (!res.ok) return '';
      const payload = await res.json();
      if (payload?.csrfToken) {
        setCsrfToken(payload.csrfToken);
        return payload.csrfToken;
      }
    } catch {
      // Backend may be offline when previewing static bundle without PHP
    }
    return '';
  };

  useEffect(() => {
    fetchCsrfToken();
  }, []);

  const handleCopyEmail = async () => {
    try {
      await navigator.clipboard.writeText(settings.email);
      setCopied(true);
      setTimeout(() => setCopied(false), 2000);
    } catch {
      setCopied(false);
    }
  };

  const validate = () => {
    const nextErrors = {};
    if (formState.name.trim().length < 2) {
      nextErrors.name = 'Please enter your name (at least 2 characters).';
    }
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(formState.email.trim())) {
      nextErrors.email = 'Please enter a valid email address.';
    }
    if (formState.message.trim().length < 10) {
      nextErrors.message = 'Please share at least 10 characters about your project.';
    }
    return nextErrors;
  };

  const handleChange = (field, value) => {
    setFormState((prev) => ({ ...prev, [field]: value }));
    if (errors[field]) {
      setErrors((prev) => ({ ...prev, [field]: undefined }));
    }
    if (serverError) {
      setServerError('');
    }
  };

  const handleSubmit = async (event) => {
    event.preventDefault();
    setServerError('');
    setSubmittedData(null);

    const validationErrors = validate();
    if (Object.keys(validationErrors).length > 0) {
      setErrors(validationErrors);
      return;
    }

    setIsSending(true);
    try {
      const token = csrfToken || (await fetchCsrfToken());
      const response = await fetch(`${apiBase}/contact.php`, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
          'Content-Type': 'application/json',
          ...(token ? { 'X-CSRF-Token': token } : {}),
        },
        body: JSON.stringify({
          ...formState,
          csrfToken: token,
        }),
      });

      const payload = await response.json().catch(() => null);

      if (!response.ok || !payload?.ok) {
        if (payload?.errors && typeof payload.errors === 'object') {
          setErrors(payload.errors);
        }
        setServerError(
          payload?.error || 'Could not reach the PHP contact service. You can email me directly below.'
        );
        if (response.status === 403) {
          await fetchCsrfToken();
        }
        return;
      }

      if (payload.csrfToken) {
        setCsrfToken(payload.csrfToken);
      }

      setSubmittedData({
        ...formState,
        serverMessage: payload.message,
        id: payload.id,
      });
      setFormState(initialForm);
      setErrors({});
    } catch {
      setServerError(
        'PHP backend unreachable (start XAMPP Apache to save submissions). You can still email me directly.'
      );
    } finally {
      setIsSending(false);
    }
  };

  const buildMailtoHref = (data) => {
    const subject = encodeURIComponent(`[${settings.brand}] ${data.projectType} inquiry from ${data.name}`);
    const body = encodeURIComponent(
      `Name: ${data.name}\nEmail: ${data.email}\nProject Type: ${data.projectType}\n\n${data.message}`
    );
    return `mailto:${settings.email}?subject=${subject}&body=${body}`;
  };

  return (
    <section id="contact" className="section" style={{ paddingTop: 0 }}>
      <div className="container">
        <Reveal>
          <div className="section-header">
            <div className="section-eyebrow">Contact</div>
            <h2 className="section-title">Let&apos;s build something together</h2>
            <p className="section-subtitle">
              Have a project in mind, need full-stack support, or want to collaborate? Reach out
              anytime.
            </p>
          </div>
        </Reveal>

        <div className="contact-grid">
          <Reveal delay={0.06} className="contact-info-list">
            <motion.div className="card contact-item" whileHover={{ y: -2 }}>
              <div className="contact-item-left">
                <div className="highlight-icon" style={{ marginBottom: 0 }}>
                  <Mail size={18} />
                </div>
                <div>
                  <div className="contact-label">Email</div>
                  <div className="contact-value">{settings.email}</div>
                </div>
              </div>
              <motion.button
                type="button"
                className="icon-btn"
                whileTap={{ scale: 0.92 }}
                onClick={handleCopyEmail}
                aria-label="Copy email address"
                title="Copy email"
              >
                {copied ? <Check size={16} /> : <Copy size={16} />}
              </motion.button>
            </motion.div>

            <motion.a
              href={settings.github}
              target="_blank"
              rel="noreferrer"
              className="card contact-item"
              whileHover={{ y: -2 }}
            >
              <div className="contact-item-left">
                <div className="highlight-icon" style={{ marginBottom: 0 }}>
                  <Github size={18} />
                </div>
                <div>
                  <div className="contact-label">GitHub</div>
                  <div className="contact-value">View Repositories</div>
                </div>
              </div>
            </motion.a>

            <motion.a
              href={settings.linkedin}
              target="_blank"
              rel="noreferrer"
              className="card contact-item"
              whileHover={{ y: -2 }}
            >
              <div className="contact-item-left">
                <div className="highlight-icon" style={{ marginBottom: 0 }}>
                  <Linkedin size={18} />
                </div>
                <div>
                  <div className="contact-label">LinkedIn</div>
                  <div className="contact-value">Connect Professionally</div>
                </div>
              </div>
            </motion.a>

            <motion.div className="card contact-item" whileHover={{ y: -2 }}>
              <div className="contact-item-left">
                <div className="highlight-icon" style={{ marginBottom: 0 }}>
                  <MapPin size={18} />
                </div>
                <div>
                  <div className="contact-label">Availability</div>
                  <div className="contact-value">{settings.location}</div>
                </div>
              </div>
            </motion.div>
          </Reveal>

          <Reveal delay={0.12}>
            {settings.contactEnabled === false ? (
              <div className="card" style={{ display: 'grid', gap: '1rem' }}>
                <h3 style={{ fontSize: '1.2rem' }}>Contact form is temporarily paused</h3>
                <p style={{ margin: 0, color: 'var(--text-muted)' }}>
                  You can reach me directly by email at <strong>{settings.email}</strong> or connect
                  via GitHub and LinkedIn.
                </p>
                <div>
                  <a href={`mailto:${settings.email}`} className="btn btn-primary btn-sm">
                    <Mail size={15} />
                    Email {settings.email}
                  </a>
                </div>
              </div>
            ) : (
            <form className="card contact-form" onSubmit={handleSubmit} noValidate>
              {/* Honeypot field for automated bot protection */}
              <input
                type="text"
                name="website"
                className="honeypot-field"
                hidden
                style={{ display: 'none' }}
                tabIndex={-1}
                autoComplete="off"
                aria-hidden="true"
                value={formState.website}
                onChange={(e) => handleChange('website', e.target.value)}
              />

              <div className="form-row">
                <div className="field">
                  <label htmlFor="contact-name">Your Name</label>
                  <input
                    id="contact-name"
                    type="text"
                    maxLength={100}
                    className={errors.name ? 'has-error' : ''}
                    placeholder="Alex Johnson"
                    value={formState.name}
                    onChange={(e) => handleChange('name', e.target.value)}
                  />
                  {errors.name && <span className="field-error">{errors.name}</span>}
                </div>

                <div className="field">
                  <label htmlFor="contact-email">Email Address</label>
                  <input
                    id="contact-email"
                    type="email"
                    maxLength={150}
                    className={errors.email ? 'has-error' : ''}
                    placeholder="alex@example.com"
                    value={formState.email}
                    onChange={(e) => handleChange('email', e.target.value)}
                  />
                  {errors.email && <span className="field-error">{errors.email}</span>}
                </div>
              </div>

              <div className="field">
                <label htmlFor="contact-type">Project Focus</label>
                <select
                  id="contact-type"
                  value={formState.projectType}
                  onChange={(e) => handleChange('projectType', e.target.value)}
                >
                  {projectTypes.map((type) => (
                    <option key={type} value={type}>
                      {type}
                    </option>
                  ))}
                </select>
                {errors.projectType && <span className="field-error">{errors.projectType}</span>}
              </div>

              <div className="field">
                <label htmlFor="contact-message">Project Details</label>
                <textarea
                  id="contact-message"
                  rows="4"
                  maxLength={3000}
                  className={errors.message ? 'has-error' : ''}
                  placeholder="Tell me about your website, web app, or stack requirements..."
                  value={formState.message}
                  onChange={(e) => handleChange('message', e.target.value)}
                />
                {errors.message && <span className="field-error">{errors.message}</span>}
              </div>

              <AnimatePresence mode="wait">
                {serverError && (
                  <motion.div
                    key="form-error"
                    className="form-status form-status-error"
                    role="alert"
                    initial={{ opacity: 0, y: 8 }}
                    animate={{ opacity: 1, y: 0 }}
                    exit={{ opacity: 0, y: -6 }}
                    transition={{ duration: 0.3, ease: smoothEase }}
                  >
                    <div>{serverError}</div>
                    <div className="form-actions">
                      <a href={buildMailtoHref(formState)} className="btn btn-secondary btn-sm">
                        <Mail size={14} />
                        Open in Email App
                      </a>
                    </div>
                  </motion.div>
                )}

                {submittedData && (
                  <motion.div
                    key="form-success"
                    className="form-status"
                    role="status"
                    initial={{ opacity: 0, y: 8 }}
                    animate={{ opacity: 1, y: 0 }}
                    exit={{ opacity: 0, y: -6 }}
                    transition={{ duration: 0.35, ease: smoothEase }}
                  >
                    <div>
                      <strong>Message #{submittedData.id ?? ''} sent!</strong>{' '}
                      {submittedData.serverMessage}
                    </div>
                    <div className="form-actions">
                      <a href={buildMailtoHref(submittedData)} className="btn btn-secondary btn-sm">
                        <Mail size={14} />
                        Also Open in Email App
                      </a>
                      <button
                        type="button"
                        className="btn btn-secondary btn-sm"
                        onClick={() => setSubmittedData(null)}
                      >
                        Dismiss
                      </button>
                    </div>
                  </motion.div>
                )}
              </AnimatePresence>

              <div className="form-actions">
                <motion.button
                  type="submit"
                  className="btn btn-primary"
                  disabled={isSending}
                  {...buttonMotion}
                >
                  {isSending ? (
                    <>
                      <Loader2 size={16} className="spin-icon" />
                      Sending...
                    </>
                  ) : (
                    <>
                      <Send size={16} />
                      Send Message
                    </>
                  )}
                </motion.button>
              </div>
            </form>
            )}
          </Reveal>
        </div>
      </div>
    </section>
  );
}
