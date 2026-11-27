import React from 'react';

interface ErrorBoundaryState {
  hasError: boolean;
}

export class ErrorBoundary extends React.Component<
  { children: React.ReactNode },
  ErrorBoundaryState
> {
  constructor(props: { children: React.ReactNode }) {
    super(props);
    this.state = { hasError: false };
  }

  static getDerivedStateFromError(): ErrorBoundaryState {
    return { hasError: true };
  }

  render(): React.ReactNode {
    if (this.state.hasError) {
      return (
        <div className="main-content" role="alert">
          <div className="alert alert-danger">
            <strong>حدث خطأ غير متوقع / Unexpected Application Error</strong>
            <p>يرجى إعادة تحميل الصفحة. Please reload the page.</p>
          </div>
        </div>
      );
    }
    return this.props.children;
  }
}
