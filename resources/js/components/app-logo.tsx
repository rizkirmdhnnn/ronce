import AppLogoIcon from '@/components/app-logo-icon';

export default function AppLogo() {
    return (
        <>
            <div className="flex aspect-square size-9 items-center justify-center rounded-lg bg-sidebar-primary text-sidebar-primary-foreground">
                <AppLogoIcon className="size-5" />
            </div>
            <div className="ml-1 grid flex-1 text-left">
                <span className="truncate text-[15px] leading-tight font-semibold tracking-tight text-sidebar-foreground">
                    ronce<span className="text-sidebar-primary">.</span>
                </span>
                <span className="truncate text-[10px] tracking-[0.18em] text-sidebar-foreground/60 uppercase">
                    Service Business OS
                </span>
            </div>
        </>
    );
}
