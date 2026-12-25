<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    Bell,
    BriefcaseBusiness,
    CalendarDays,
    ChartNoAxesColumn,
    ClipboardCheck,
    Clock,
    FileClock,
    FilePenLine,
    ListTree,
    Mails,
    Contact,
    FileSearch,
    Globe,
    HandCoins,
    Handshake,
    IdCard,
    ImageUp,
    Images,
    LayoutGrid,
    MapPin,
    Library,
    MapPinCheck,
    MessageSquareWarning,
    Newspaper,
    Palmtree,
    ReceiptText,
    Settings2,
    Wallet,
    UserCog,
    Users,
} from '@lucide/vue';
import { computed } from 'vue';
import AppLogo from '@/components/AppLogo.vue';
import NavFooter from '@/components/NavFooter.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { usePermissions } from '@/composables/usePermissions';
import { dashboard, home } from '@/routes';
import { index as staffAttendance } from '@/routes/admin/attendance';
import { index as attendanceReports } from '@/routes/admin/attendance-reports';
import { index as attendanceSettings } from '@/routes/admin/attendance-settings';
import { index as correctionRequests } from '@/routes/admin/corrections';
import { index as donations } from '@/routes/admin/donations';
import { index as gallery } from '@/routes/admin/gallery';
import { edit as homepagePhotos } from '@/routes/admin/homepage-photos';
import { index as news } from '@/routes/admin/news';
import { index as opportunities } from '@/routes/admin/opportunities';
import { index as partners } from '@/routes/admin/partners';
import { index as payroll } from '@/routes/admin/payroll';
import { edit as menus } from '@/routes/admin/menus';
import { index as newsletters } from '@/routes/admin/newsletters';
import { index as pageText } from '@/routes/admin/page-text';
import { index as programmes } from '@/routes/admin/programmes';
import { index as publications } from '@/routes/admin/publications';
import { index as statistics } from '@/routes/admin/statistics';
import { index as staffAccounts } from '@/routes/admin/staff';
import { index as team } from '@/routes/admin/team';
import { edit as timesheetSettings } from '@/routes/admin/timesheet-settings';
import { edit as websiteSettings } from '@/routes/admin/website-settings';
import { index as myAttendance } from '@/routes/attendance';
import { index as myLeave } from '@/routes/leave';
import { index as locationReviews } from '@/routes/location-reviews';
import { index as notifications } from '@/routes/notifications';
import { index as myPayslips } from '@/routes/payslips';
import { index as reviews } from '@/routes/reviews';
import { index as timesheetReviews } from '@/routes/timesheet-reviews';
import type { NavItem } from '@/types';

const page = usePage();
const { can } = usePermissions();

const mainNavItems = computed<NavItem[]>(() => {
    const auth = page.props.auth;
    const items: NavItem[] = [
        {
            title: 'Today',
            href: dashboard(),
            icon: Clock,
        },
        {
            title: 'My attendance',
            href: myAttendance(),
            icon: CalendarDays,
        },
        {
            title: 'My requests',
            href: myLeave(),
            icon: Palmtree,
        },
        {
            title: 'My payslips',
            href: myPayslips(),
            icon: ReceiptText,
        },
    ];

    if (auth.isReviewer) {
        items.push({
            title: 'Requests to review',
            href: reviews(),
            icon: ClipboardCheck,
            badge: auth.reviewsWithMe,
        });
    }

    if (auth.reviewsTimesheets) {
        items.push({
            title: 'Timesheets to review',
            href: timesheetReviews(),
            icon: FileClock,
        });
    }

    if (auth.reviewsLocations) {
        items.push({
            title: 'Clock-ins to review',
            href: locationReviews(),
            icon: MapPinCheck,
            badge: auth.locationReviewsWithMe,
        });
    }

    items.push({
        title: 'Notifications',
        href: notifications(),
        icon: Bell,
        badge: auth.unreadNotifications,
    });

    return items;
});

/** The items the signed-in user has permission for. */
const permitted = (items: NavItem[]): NavItem[] =>
    items.filter((item) => {
        if (item.permission === 'attendance-settings') {
            return can('work-locations.manage') || can('working-hours.manage');
        }

        return !item.permission || can(item.permission);
    });

const allAdminNavItems: NavItem[] = [
    {
        title: 'Staff attendance',
        href: staffAttendance(),
        permission: 'attendance.review',
        icon: Users,
    },
    {
        title: 'Attendance reports',
        href: attendanceReports(),
        permission: 'attendance.review',
        icon: FileSearch,
    },
    {
        title: 'Correction requests',
        href: correctionRequests(),
        permission: 'attendance.review',
        icon: MessageSquareWarning,
    },
    {
        title: 'Timesheet settings',
        href: timesheetSettings(),
        permission: 'timesheets.configure',
        icon: Settings2,
    },
    {
        title: 'Attendance settings',
        href: attendanceSettings(),
        icon: MapPin,
        permission: 'attendance-settings',
    },
    {
        title: 'Payroll',
        href: payroll(),
        permission: 'salaries.view',
        icon: Wallet,
    },
    {
        title: 'Staff accounts',
        href: staffAccounts(),
        permission: 'staff.view',
        icon: UserCog,
    },
    {
        title: 'Donations',
        href: donations(),
        permission: 'donations.manage',
        icon: HandCoins,
    },
];

const allWebsiteNavItems: NavItem[] = [
    {
        title: 'Programmes',
        href: programmes(),
        permission: 'programmes.manage',
        icon: LayoutGrid,
    },
    {
        title: 'Publications',
        href: publications(),
        permission: 'website.edit',
        icon: Library,
    },
    {
        title: 'Team page',
        href: team(),
        permission: 'website.edit',
        icon: IdCard,
    },
    {
        title: 'Opportunities',
        href: opportunities(),
        permission: 'website.edit',
        icon: BriefcaseBusiness,
    },
    {
        title: 'News & events',
        href: news(),
        permission: 'website.edit',
        icon: Newspaper,
    },
    {
        title: 'Newsletter',
        href: newsletters(),
        permission: 'website.publish',
        icon: Mails,
    },
    {
        title: 'Media gallery',
        href: gallery(),
        permission: 'website.edit',
        icon: Images,
    },
    {
        title: 'Homepage photos',
        href: homepagePhotos(),
        permission: 'website.publish',
        icon: ImageUp,
    },
    {
        title: 'Partners',
        href: partners(),
        permission: 'website.edit',
        icon: Handshake,
    },
    {
        title: 'Statistics',
        href: statistics(),
        permission: 'statistics.manage',
        icon: ChartNoAxesColumn,
    },
    {
        title: 'Page text',
        href: pageText(),
        permission: 'website.publish',
        icon: FilePenLine,
    },
    {
        title: 'Menus',
        href: menus(),
        permission: 'website.publish',
        icon: ListTree,
    },
    {
        title: 'Contact details',
        href: websiteSettings(),
        permission: 'website.publish',
        icon: Contact,
    },
];

const adminNavItems = computed(() => permitted(allAdminNavItems));
const websiteNavItems = computed(() => permitted(allWebsiteNavItems));

const footerNavItems: NavItem[] = [
    {
        title: 'Public website',
        href: home(),
        icon: Globe,
    },
];
</script>

<template>
    <Sidebar collapsible="icon" variant="sidebar">
        <SidebarHeader
            class="border-b-4 border-sun-400 py-4 group-data-[collapsible=icon]:py-2"
        >
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton
                        size="lg"
                        as-child
                        class="hover:bg-transparent active:bg-transparent"
                    >
                        <Link :href="dashboard()">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent class="pt-4">
            <NavMain :items="mainNavItems" />
            <NavMain
                v-if="adminNavItems.length"
                :items="adminNavItems"
                label="Admin"
            />
            <NavMain
                v-if="websiteNavItems.length"
                :items="websiteNavItems"
                label="Website"
            />
        </SidebarContent>

        <SidebarFooter>
            <NavFooter :items="footerNavItems" />
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
