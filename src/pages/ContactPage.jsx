import Contact from '../components/Contact';
import { PageTransition } from '../components/MotionPrimitives';

export default function ContactPage() {
  return (
    <PageTransition>
      <div className="page-section">
        <Contact />
      </div>
    </PageTransition>
  );
}
