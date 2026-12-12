import { Link } from "@inertiajs/react";
import { BookOpen, FolderGit2, LayoutGrid, Scissors } from "lucide-react";
import AppLogo from "@/components/app-logo";
import { NavFooter } from "@/components/nav-footer";
import { NavMain } from "@/components/nav-main";
import { NavUser } from "@/components/nav-user";
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from "@/components/ui/sidebar";
import { dashboard } from "@/routes";
import { index as servicesIndex } from "@/actions/App/Http/Controllers/Admin/ServiceController";
import type { NavItem } from "@/types";
import { useAuth } from "@/hooks/use-auth";
import { isAdmin } from "@/lib/roles";
import { CalendarPlus, CalendarCheck } from "lucide-react";
import {
    create as appointmentsCreate,
    index as appointmentsIndex,
} from "@/actions/App/Http/Controllers/Client/AppointmentController";

export function AppSidebar() {
    const { user } = useAuth();

    const mainNavItems: NavItem[] = [
        {
            title: "Dashboard",
            href: dashboard(),
            icon: LayoutGrid,
        },
        ...(isAdmin(user)
            ? [
                  {
                      title: "Serviços",
                      href: servicesIndex(),
                      icon: Scissors,
                  } satisfies NavItem,
              ]
            : []),
        {
            title: "Agendar",
            href: appointmentsCreate().url,
            icon: CalendarPlus,
        },
        {
            title: "Meus agendamentos",
            href: appointmentsIndex().url,
            icon: CalendarCheck,
        },
    ];

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={dashboard()} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain items={mainNavItems} />
            </SidebarContent>

            <SidebarFooter>
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
