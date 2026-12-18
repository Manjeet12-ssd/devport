import { Link, useParams } from 'react-router-dom';
import { motion } from 'framer-motion';
import { ArrowLeft, ArrowRight, CheckCircle2, Github, Layers } from 'lucide-react';
import { PageTransition, Reveal, buttonMotion } from '../components/MotionPrimitives';
import { useSiteSettings } from '../context/SiteSettingsContext';

const MotionLink = motion.create(Link);

export default function ProjectDetailPage() {
  const { id } = useParams();
  const { projects } = useSiteSettings();
  const project = projects.find((item) => item.id === id);

  if (!project) {
    return (
      <PageTransition>
        <section className="page-section">
          <div className="container">
            <div className="card" style={{ textAlign: 'center', padding: '3rem 1.5rem' }}>
              <h1 className="section-title">Project not found</h1>
              <p className="section-subtitle" style={{ marginBottom: '1.5rem' }}>
                The project you requested could not be found in this portfolio.
              </p>
              <MotionLink to="/projects" className="btn btn-primary" {...buttonMotion}>
                <ArrowLeft size={16} />
                Back to Projects
              </MotionLink>
            </div>
          </div>
        </section>
      </PageTransition>
    );
  }

  return (
    <PageTransition>
      <section className="page-section">
        <div className="container">
          <Reveal>
            <div style={{ marginBottom: '1.5rem' }}>
              <MotionLink to="/projects" className="btn btn-secondary btn-sm" {...buttonMotion}>
                <ArrowLeft size={15} />
                All Projects
              </MotionLink>
            </div>

            <div className="section-header" style={{ maxWidth: '820px' }}>
              <div className="section-eyebrow">
                <Layers size={14} />
                Project Case Study
              </div>
              <h1 className="section-title">{project.title}</h1>
              <p className="section-subtitle">{project.description}</p>
            </div>
          </Reveal>

          <Reveal delay={0.08}>
            <img src={project.image} alt={project.imageAlt} className="detail-hero-img" />
          </Reveal>

          <div className="detail-grid">
            <Reveal delay={0.12} className="card">
              <h2 style={{ fontSize: '1.25rem', marginBottom: '0.75rem' }}>
                Architecture & Engineering
              </h2>
              <p style={{ color: 'var(--text-muted)', margin: '0 0 1.25rem' }}>
                {project.architecture}
              </p>

              <h3 style={{ fontSize: '1.02rem', marginBottom: '0.75rem' }}>Key Deliverables</h3>
              <ul className="project-highlights" style={{ marginBottom: 0 }}>
                {project.highlights.map((point) => (
                  <li key={point}>
                    <CheckCircle2 size={16} />
                    <span>{point}</span>
                  </li>
                ))}
              </ul>
            </Reveal>

            <Reveal delay={0.16} className="card" style={{ display: 'grid', gap: '1.25rem' }}>
              <div>
                <h2 style={{ fontSize: '1.15rem', marginBottom: '0.75rem' }}>Technologies Used</h2>
                <div className="tag-row">
                  {project.stack.map((tech) => (
                    <span key={tech} className="tech-tag">
                      {tech}
                    </span>
                  ))}
                </div>
              </div>

              <div className="form-actions">
                <motion.a
                  href={project.repoUrl}
                  target="_blank"
                  rel="noreferrer"
                  className="btn btn-secondary"
                  {...buttonMotion}
                >
                  <Github size={16} />
                  Source Code
                </motion.a>
                <MotionLink to="/contact" className="btn btn-primary" {...buttonMotion}>
                  Build Similar Project
                  <ArrowRight size={16} />
                </MotionLink>
              </div>
            </Reveal>
          </div>
        </div>
      </section>
    </PageTransition>
  );
}
