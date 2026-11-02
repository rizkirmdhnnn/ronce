import type { SVGAttributes } from 'react';

export default function AppLogoIcon(props: SVGAttributes<SVGElement>) {
    return (
        <svg
            {...props}
            viewBox="0 0 120 104"
            xmlns="http://www.w3.org/2000/svg"
            aria-hidden="true"
        >
            <path
                d="M22 72 C37 72 38 31 60 31 C82 31 83 72 98 72"
                fill="none"
                stroke="currentColor"
                strokeWidth="9"
                strokeLinecap="round"
            />
            <circle cx="18" cy="72" r="10" fill="currentColor" />
            <circle cx="60" cy="31" r="10" fill="currentColor" opacity="0.65" />
            <circle cx="102" cy="72" r="10" fill="currentColor" />
        </svg>
    );
}
