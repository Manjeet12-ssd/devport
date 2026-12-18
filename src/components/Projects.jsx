import { useState } from 'react';
import { Link } from 'react-router-dom';
import { AnimatePresence, motion } from 'framer-motion';
import { ArrowRight, CheckCircle2, Github } from 'lucide-react';
import { projectFilters } from '../data/portfolioData';
import { useSiteSettings } from '../context/SiteSettingsContext';
import { Reveal, buttonMotion, hoverLift, smoothEase, smoothSpring } from './MotionPrimitives';

const MotionLink = motion.create(Link);

export default function Projects() {
  const { projects } = useSiteSettings();
  const [activeFilter, setActiveFilter] = useState('all');

  const filteredProjects =
    activeFilter === 'all'
      ? projects
      : projects.filter((project) => project.category === activeFilter);

  return (
    <section id="projects" className="section" style={{ paddingTop: 0 }}>
      <div className="container">
        <Reveal>
          <div className="section-header">
            <div className="section-eyebrow">Featured Work</div>
            <h1 className="section-title">Selected full-stack projects</h1>
            <p className="section-subtitle">
              Filter by stack or open any project for a closer look at its architecture and
              deliverables.
            </p>
          </div>
        </Reveal>

        <div className="filter-bar" role="tablist" aria-label="Filter projects by stack">
          {projectFilters.map((filter) => {
            const isActive = activeFilter === filter.id;
            return (
              <motion.button
                key={filter.id}
                type="button"
                role="tab"
                aria-selected={isActive}
                className={`filter-pill ${isActive ? 'active' : ''}`}
                whileHover={{ y: -1 }}
                whileTap={{ scale: 0.95 }}
                onClick={() => setActiveFilter(filter.id)}
              >
                {isActive && (
                  <motion.span
                    layoutId="projects-active-pill"
                    className="filter-pill-bg"
                    transition={smoothSpring}
                  />
                )}
                <span className="filter-pill-label">{filter.label}</span>
              </motion.button>
            );
          })}
        </div>

        <motion.div layout="position" className="projects-grid">
          <AnimatePresence mode="popLayout">
            {filteredProjects.map((project) => (
              <motion.article
                key={project.id}
                layout="position"
                initial={{ opacity: 0, y: 18, scale: 0.98 }}
                animate={{ opacity: 1, y: 0, scale: 1 }}
                exit={{ opacity: 0, scale: 0.96 }}
                transition={{ duration: 0.48, ease: smoothEase }}
                whileHover={hoverLift}
                className="card project-card"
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
                    <h2 className="project-title">{project.title}</h2>
                    <p className="project-desc">{project.description}</p>

                    <ul className="project-highlights">
                      {project.highlights.map((point) => (
                        <li key={point}>
                          <CheckCircle2 size={15} />
                          <span>{point}</span>
                        </li>
                      ))}
                    </ul>

                    <div className="tag-row">
                      {project.stack.map((tech) => (
                        <span key={tech} className="tech-tag">
                          {tech}
                        </span>
                      ))}
                    </div>
                  </div>
                </div>

                <div className="project-footer">
                  <motion.a
                    href={project.repoUrl}
                    target="_blank"
                    rel="noreferrer"
                    className="btn btn-secondary btn-sm"
                    {...buttonMotion}
                  >
                    <Github size={15} />
                    Source Code
                  </motion.a>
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
          </AnimatePresence>
        </motion.div>
      </div>
    </section>
  );
}
