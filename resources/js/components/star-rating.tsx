import { Star } from 'lucide-react';
import { cn } from '@/lib/utils';

type Props = {
    value: number;
    onChange?: (value: number) => void;
    size?: 'sm' | 'md';
};

/**
 * Five stars. Read-only when onChange is not given, otherwise a row of buttons.
 */
export default function StarRating({ value, onChange, size = 'md' }: Props) {
    const dimension = size === 'sm' ? 'size-4' : 'size-6';

    return (
        <div
            className="inline-flex items-center gap-0.5"
            role={onChange ? 'radiogroup' : 'img'}
            aria-label={`${value} out of 5 stars`}
        >
            {[1, 2, 3, 4, 5].map((n) => {
                const star = (
                    <Star
                        className={cn(
                            dimension,
                            n <= value
                                ? 'fill-sidebar-primary text-sidebar-primary'
                                : 'text-muted-foreground/40',
                        )}
                    />
                );

                return onChange ? (
                    <button
                        key={n}
                        type="button"
                        role="radio"
                        aria-checked={n === value}
                        aria-label={`${n} star${n > 1 ? 's' : ''}`}
                        onClick={() => onChange(n)}
                        className="rounded-sm p-0.5 hover:scale-110 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                    >
                        {star}
                    </button>
                ) : (
                    <span key={n}>{star}</span>
                );
            })}
        </div>
    );
}
