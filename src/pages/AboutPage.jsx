import About from '../components/About';
import { PageTransition } from '../components/MotionPrimitives';
import Workflow from '../components/Workflow';

export default function AboutPage() {
  return (
    <PageTransition>
      <div className="page-section">
        <About />
        <Workflow />
      </div>
    </PageTransition>
  );
}
