import { Moon, Sun } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { useAppearance } from '@/hooks/use-appearance';

export function ThemeToggle({ className }: { className?: string }) {
    const { resolvedAppearance, updateAppearance } = useAppearance();
    const dark = resolvedAppearance === 'dark';
    const label = dark ? 'Use light mode' : 'Use dark mode';

    return (
        <Button
            type="button"
            variant="outline"
            size="icon"
            className={className}
            aria-label={label}
            title={label}
            onClick={() => updateAppearance(dark ? 'light' : 'dark')}
        >
            {dark ? <Sun /> : <Moon />}
        </Button>
    );
}
