export type NavigationItem = {
    label: string;
    icon: string;
    href: string;
    group: string;
    active: boolean;
};
export type Tenant = {
    id: string;
    name: string;
    status: string;
    status_label: string;
    primary_domain: string | null;
    issues: { category: string }[];
    next_visit: { scheduled_at: string } | null;
};
type Count = number | null;
type Service = {
    label: string;
    status: string;
    detail: string;
    action_url?: string;
    measured_at?: string;
    source?: string;
};
export type Dashboard = {
    operator: { id: string | number; name: string };
    navigation: NavigationItem[];
    groups: { key: string; label: string }[];
    supportAccess: null | {
        scope_label: string;
        tenant_name: string;
        expires_at: string;
        show_url: string;
        end_url: string;
    };
    snapshot: {
        summary: {
            total_tenants: Count;
            active_tenants: Count;
            inactive_tenants: Count;
            checked_tenants: Count;
            measured_at: string;
        };
        tenants_table_available: boolean;
        tenants_table: Tenant[];
        online_accounts_5min: Count;
        data_status: Record<string, { status: string }>;
        support: { available: boolean; open: Count; urgent: Count };
        registration: { new: Count };
        mentoring: { scheduled: Count; waiting_contact: Count };
        chat: { handoff_count: Count };
        active_incidents: {
            id: number;
            service_scope: string;
            started_at: string;
        }[];
        recovered_incidents: { id: number; resolved_at: string }[];
        critical_alerts: { id: number; title: string; created_at: string }[];
        checks: Service[];
    };
};

export class AccessDenied extends Error {}

export async function loadDashboard(signal: AbortSignal): Promise<Dashboard> {
    const response = await fetch("/platform/api/dashboard", {
        headers: { Accept: "application/json" },
        credentials: "same-origin",
        cache: "no-store",
        signal,
    });
    if (
        response.status === 401 ||
        response.status === 403 ||
        response.redirected
    ) {
        throw new AccessDenied();
    }
    if (!response.ok) throw new Error("Dashboard unavailable");
    const { ok, data } = await response.json();
    const snapshot = data?.snapshot;
    if (
        !ok ||
        !data?.operator ||
        !Array.isArray(data.navigation) ||
        !Array.isArray(data.groups) ||
        !snapshot?.summary ||
        !snapshot.data_status ||
        !snapshot.support ||
        !snapshot.chat ||
        !snapshot.registration ||
        !snapshot.mentoring ||
        ![
            snapshot.checks,
            snapshot.tenants_table,
            snapshot.active_incidents,
            snapshot.recovered_incidents,
            snapshot.critical_alerts,
        ].every(Array.isArray)
    ) {
        throw new Error("Incomplete dashboard response");
    }
    return data;
}
