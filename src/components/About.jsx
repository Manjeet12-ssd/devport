import { motion } from 'framer-motion';
import { Database, Layers, Layout, Server } from 'lucide-react';
import { profile } from '../data/portfolioData';
import { useSiteSettings } from '../context/SiteSettingsContext';
import { Reveal, hoverLift, smoothEase } from './MotionPrimitives';

const highlights = [
  {
    icon: Layout,
    title: 'Modern & Classic UI',
    desc: 'From React and Vue SPAs to clean HTML, CSS, jQuery, and AJAX interfaces.',
  },
  {
    icon: Server,
    title: 'Scalable Backends',
    desc: 'MVC web apps and REST APIs with PHP, Laravel, Node.js, and Express.js.',
  },
  {
    icon: Database,
    title: 'Relational Databases',
    desc: 'Normalized schemas, migrations, and tuned SQL queries in MySQL & PostgreSQL.',
  },
  {
    icon: Layers,
    title: 'Full-Stack Ownership',
    desc: 'Connecting frontend, APIs, auth, and database layers into one cohesive product.',
  },
];

export default function About() {
  const { settings } = useSiteSettings();

  return (
    <section id="about" className="section" style={{ paddingTop: 0 }}>
      <div className="container">
        <Reveal>
          <div className="section-header">
            <div className="section-eyebrow">About Me</div>
            <h2 className="section-title">Versatile full-stack craftsmanship</h2>
            <p className="section-subtitle">
              Bridging reliable server-side engineering with crisp, responsive user interfaces.
            </p>
          </div>
        </Reveal>

        <div className="about-grid">
          <Reveal delay={0.08} className="about-copy">
            {profile.aboutParagraphs.map((paragraph, index) => (
              <p key={index}>{paragraph}</p>
            ))}
            <div className="tag-row" style={{ marginTop: '1.25rem' }}>
              <span className="tech-tag">{settings.location}</span>
              <span className="tech-tag">Clean MVC & REST Architecture</span>
              <span className="tech-tag">Responsive & Cross-Browser</span>
            </div>
          </Reveal>

          <div className="about-highlights">
            {highlights.map((item, idx) => {
              const Icon = item.icon;
              return (
                <motion.article
                  key={item.title}
                  className="card"
                  initial={{ opacity: 0, y: 18 }}
                  whileInView={{ opacity: 1, y: 0 }}
                  viewport={{ once: true, amount: 0.16 }}
                  transition={{ duration: 0.65, delay: idx * 0.08, ease: smoothEase }}
                  whileHover={hoverLift}
                >
                  <div className="highlight-icon">
                    <Icon size={20} />
                  </div>
                  <h3 className="highlight-title">{item.title}</h3>
                  <p className="highlight-desc">{item.desc}</p>
                </motion.article>
              );
            })}
          </div>
        </div>
      </div>
    </section>
  );
}
