import { Link } from 'react-router-dom';
import { motion } from 'framer-motion';
import { ArrowRight, CheckCircle2, Layers } from 'lucide-react';
import Hero from '../components/Hero';
import { useSiteSettings } from '../context/SiteSettingsContext';
import { PageTransition, Reveal, buttonMotion, hoverLift, smoothEase } from '../components/MotionPrimitives';

const MotionLink = motion.create(Link);

export default function HomePage() {
  const { skills, projects } = useSiteSettings();
  const featuredSkills = skills.slice(0, 6);
  const featuredProjects = projects.slice(0, 2);

  return (
    <PageTransition>
      <Hero />

      {/* Core Stack Preview */}
      <section className="section">
        <div className="container">
          <Reveal>
            <div className="section-header-row">
              <div className="section-header" style={{ marginBottom: 0 }}>
                <div className="section-eyebrow">
                  <Layers size={14} />
                  Core Stack
                </div>
                <h2 className="section-title">Full-stack toolkit at a glance</h2>
                <p className="section-subtitle">
                  From HTML, CSS, jQuery, and AJAX to React, Vue, PHP, Laravel, Node.js, MySQL, and
                  PostgreSQL.
                </p>
              </div>
              <MotionLink to="/skills" className="btn btn-secondary" {...buttonMotion}>
                Explore All {skills.length} Skills
                <ArrowRight size={16} />
              </MotionLink>
            </div>
          </Reveal>

          <div className="skills-grid">
            {featuredSkills.map((skill, idx) => (
              <motion.article
                key={skill.name}
                className="card skill-card"
                initial={{ opacity: 0, y: 16 }}
                whileInView={{ opacity: 1, y: 0 }}
                viewport={{ once: true, amount: 0.15 }}
                transition={{ duration: 0.55, delay: idx * 0.05, ease: smoothEase }}
                whileHover={hoverLift}
              >
                <div className="skill-top">
                  <div className="skill-name-wrap">
                    <span
                      className="skill-swatch"
                      style={{ backgroundColor: skill.color }}
                      aria-hidden="true"
                    />
                    <h3 className="skill-name">{skill.name}</h3>
                  </div>
                  <span className="skill-badge">{skill.level}</span>
                </div>
                <p className="skill-summary">{skill.summary}</p>
              </motion.article>
            ))}
          </div>
        </div>
      </section>

      {/* Featured Projects Preview */}
      <section className="section" style={{ paddingTop: '1.5rem' }}>
        <div className="container">
          <Reveal>
            <div className="section-header-row">
              <div className="section-header" style={{ marginBottom: 0 }}>
                <div className="section-eyebrow">Featured Work</div>
                <h2 className="section-title">Recent full-stack builds</h2>
                <p className="section-subtitle">
                  Explore detailed case studies or browse every project by stack.
                </p>
              </div>
              <MotionLink to="/projects" className="btn btn-secondary" {...buttonMotion}>
                View All Projects
                <ArrowRight size={16} />
              </MotionLink>
            </div>
          </Reveal>

          <div className="projects-grid">
            {featuredProjects.map((project, idx) => (
              <motion.article
                key={project.id}
                className="card project-card"
                initial={{ opacity: 0, y: 18 }}
                whileInView={{ opacity: 1, y: 0 }}
                viewport={{ once: true, amount: 0.15 }}
                transition={{ duration: 0.58, delay: idx * 0.08, ease: smoothEase }}
                whileHover={hoverLift}
              >
                <div>
                  <div className="project-thumb-wrap">
                    <img
                      src={project.image}
                      alt={project.imageAlt}
                      className="project-thumb"
                      loading="lazy"
                    />
                  </div>
                  <div className="project-body">
                    <h3 className="project-title">{project.title}</h3>
                    <p className="project-desc">{project.description}</p>
                    <ul className="project-highlights">
                      {project.highlights.map((point) => (
                        <li key={point}>
                          <CheckCircle2 size={15} />
                          <span>{point}</span>
                        </li>
                      ))}
                    </ul>
                  </div>
                </div>
                <div className="project-footer">
                  <MotionLink
                    to={`/projects/${project.id}`}
                    className="btn btn-primary btn-sm"
                    {...buttonMotion}
                  >
                    Case Study
                    <ArrowRight size={15} />
                  </MotionLink>
                </div>
              </motion.article>
            ))}
          </div>
        </div>
      </section>

      {/* Bottom CTA Banner */}
      <section className="section" style={{ paddingTop: '1.5rem' }}>
        <div className="container">
          <Reveal>
            <div className="cta-banner">
              <div>
                <div className="section-eyebrow" style={{ marginBottom: '0.4rem' }}>
                  Ready to collaborate
                </div>
                <h2 className="section-title" style={{ marginBottom: '0.4rem' }}>
                  Need a full-stack web developer?
                </h2>
                <p className="section-subtitle">
                  Let&apos;s discuss your React, Vue, PHP/Laravel, Node.js, or SQL project.
                </p>
              </div>
              <MotionLink to="/contact" className="btn btn-primary" {...buttonMotion}>
                Start a Conversation
                <ArrowRight size={17} />
              </MotionLink>
            </div>
          </Reveal>
        </div>
      </section>
    </PageTransition>
  );
}
