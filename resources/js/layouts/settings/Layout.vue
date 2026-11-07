<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { UserRound, ShieldCheck } from '@lucide/vue';
import '../../../css/premium-workspace.css';
import WorkspaceValidation from '@/components/sip-tuntas/WorkspaceValidation.vue';
import { usePasswordConfirmation } from '@/composables/usePasswordConfirmation';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { toUrl } from '@/lib/utils';
import { edit as editProfile } from '@/routes/profile';
import { edit as editSecurity } from '@/routes/security';

const sidebarNavItems = [
    {
        title: 'Profil',
        href: editProfile(),
        icon: UserRound,
        description: 'Identitas akun Anda',
    },
    {
        title: 'Keamanan',
        href: editSecurity(),
        requiresPassword: true,
        icon: ShieldCheck,
        description: 'Password dan autentikasi',
    },
];

const { isCurrentOrParentUrl } = useCurrentUrl();
const { run: withPasswordConfirmation } = usePasswordConfirmation();
function confirmNavigation(item: (typeof sidebarNavItems)[number]) {
    if (!item.requiresPassword) return;
    void withPasswordConfirmation(() => router.visit(item.href));
    return false;
}
</script>

<template>
    <main class="premium-surface workspace-settings">
        <header class="workspace-settings-header">
            <h1>Pengaturan akun</h1>
            <p>Kelola identitas, keamanan, dan kenyamanan ruang kerja Anda.</p>
        </header>
        <div class="workspace-settings-grid">
            <aside>
                <nav
                    class="workspace-settings-nav"
                    aria-label="Pengaturan akun"
                >
                    <Link
                        v-for="item in sidebarNavItems"
                        :key="toUrl(item.href)"
                        :href="item.href"
                        :on-before="() => confirmNavigation(item)"
                        :aria-current="
                            isCurrentOrParentUrl(item.href) ? 'page' : undefined
                        "
                    >
                        <component
                            :is="item.icon"
                            :size="19"
                            aria-hidden="true"
                        />
                        <span
                            ><strong>{{ item.title }}</strong
                            ><small>{{ item.description }}</small></span
                        >
                    </Link>
                </nav>
            </aside>
            <section class="workspace-settings-content">
                <WorkspaceValidation><slot /></WorkspaceValidation>
            </section>
        </div>
    </main>
</template>
