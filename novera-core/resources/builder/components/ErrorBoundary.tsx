import { Component, type ErrorInfo, type ReactNode } from 'react';

interface Props {
    label: string;
    children: ReactNode;
}

interface State {
    hasError: boolean;
    message: string;
}

export class ErrorBoundary extends Component<Props, State> {
    state: State = { hasError: false, message: '' };

    static getDerivedStateFromError(error: Error): State {
        return { hasError: true, message: error.message };
    }

    componentDidCatch(error: Error, info: ErrorInfo): void {
        console.error(`[NoveraBuilder:${this.props.label}]`, error, info);
    }

    render(): ReactNode {
        if (this.state.hasError) {
            return (
                <div
                    role="alert"
                    className="rounded border border-red-300 bg-red-50 p-3 text-sm text-red-900"
                >
                    خطا در رندر بخش {this.props.label}: {this.state.message}
                </div>
            );
        }
        return this.props.children;
    }
}
