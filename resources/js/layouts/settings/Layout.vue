<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { UserRound, ShieldCheck, Palette } from '@lucide/vue';
import '../../../css/premium-workspace.css';
import WorkspaceValidation from '@/components/sip-tuntas/WorkspaceValidation.vue';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { toUrl } from '@/lib/utils';
import { edit as editAppearance } from '@/routes/appearance';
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
        icon: ShieldCheck,
        description: 'Password dan autentikasi',
    },
    {
        title: 'Tampilan',
        href: editAppearance(),
        icon: Palette,
        description: 'Preferensi tema',
    },
];

const { isCurrentOrParentUrl } = useCurrentUrl();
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
