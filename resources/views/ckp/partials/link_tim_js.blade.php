<script>
window.ckpLinkTimMixin = function (teamsKey, groupsKey, ownMapKey) {
    return {
        linkTimOpen: false,
        linkTargetId: null,
        linkTargetUraian: '',
        linkTargetSatuan: '',
        linkTargetKuantitas: 0,
        linkSelectedKeys: [],
        linkSearch: '',
        linkTeamFilter: '',
        teamActivityTeams: window[teamsKey] || [],
        teamActivityGroups: window[groupsKey] || [],
        ownTargetsMap: window[ownMapKey] || {},
        openLinkTimModal(id) {
            const t = this.ownTargetsMap[id] || this.ownTargetsMap[String(id)];
            if (!t) return;
            this.linkTargetId = t.id;
            this.linkTargetUraian = t.uraian || '';
            this.linkTargetSatuan = t.satuan || '';
            this.linkTargetKuantitas = parseFloat(t.target) || 0;
            this.linkSelectedKeys = Array.isArray(t.linkedKeys) ? [...t.linkedKeys] : [];
            this.linkSearch = '';
            this.linkTeamFilter = this.teamActivityTeams.length === 1
                ? (this.teamActivityTeams[0].id === null ? 'all' : String(this.teamActivityTeams[0].id))
                : '';
            this.linkTimOpen = true;
            if (typeof this.$nextTick === 'function') {
                this.$nextTick(() => {
                    if (this.$refs && this.$refs.linkTeamSelect) {
                        this.$refs.linkTeamSelect.value = this.linkTeamFilter;
                    }
                });
            }
        },
        filteredTeamGroups() {
            const q = (this.linkSearch || '').toLowerCase().trim();
            const tf = String(this.linkTeamFilter ?? '').trim();
            return this.teamActivityGroups.filter(grp => {
                const matchTeam = tf === ''
                    || (tf === 'all' && (grp.tim_kerja_id === null || grp.tim_kerja_id === undefined))
                    || String(grp.tim_kerja_id) === tf;
                const matchText = !q
                    || (grp.uraian_kegiatan && grp.uraian_kegiatan.toLowerCase().includes(q))
                    || (grp.tim_nama && grp.tim_nama.toLowerCase().includes(q))
                    || (grp.tim_singkatan && grp.tim_singkatan.toLowerCase().includes(q))
                    || (grp.satuan && grp.satuan.toLowerCase().includes(q))
                    || (Array.isArray(grp.members) && grp.members.some(m => (m.user_name || '').toLowerCase().includes(q)));
                return matchTeam && matchText;
            });
        },
        toggleTeamGroup(key) {
            const idx = this.linkSelectedKeys.indexOf(key);
            if (idx >= 0) {
                this.linkSelectedKeys.splice(idx, 1);
            } else {
                this.linkSelectedKeys.push(key);
            }
        },
        selectAllFilteredTeamGroups() {
            for (const grp of this.filteredTeamGroups()) {
                if (!this.linkSelectedKeys.includes(grp.key)) {
                    this.linkSelectedKeys.push(grp.key);
                }
            }
        },
        clearSelectedTeamGroups() {
            this.linkSelectedKeys = [];
        },
        linkPreviewSummary() {
            const selected = this.teamActivityGroups.filter(grp => this.linkSelectedKeys.includes(grp.key));
            let sumTarget = 0;
            let sumRealisasi = 0;
            let memberCount = 0;
            for (const grp of selected) {
                sumTarget += parseFloat(grp.sum_target) || 0;
                sumRealisasi += parseFloat(grp.sum_realisasi) || 0;
                memberCount += Number(grp.member_count) || 0;
            }
            const estimasiRealisasi = Math.round(sumRealisasi * 100) / 100;
            return {
                count: selected.length,
                memberCount,
                sumTarget: Math.round(sumTarget * 100) / 100,
                sumRealisasi: Math.round(sumRealisasi * 100) / 100,
                estimasiRealisasi
            };
        }
    };
};
</script>
