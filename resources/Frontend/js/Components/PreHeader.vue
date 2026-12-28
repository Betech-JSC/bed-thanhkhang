<template>
    <div v-if="displayPhone || displayEmail" class="max-lg:hidden h-6 bg-[#2B40B6] flex items-center">
        <div class="container flex items-center justify-end">
            <div class="flex items-center xl:space-x-3 lg:space-x-2">
                <div v-if="displayPhone" class="flex space-x-1 body-3">
                    <div class="text-white">{{ tt('Hotline') }}</div>
                    <a
                        :href="'tel:' + cleanPhone"
                        class="text-white lg:hover:text-green-default lg:duration-150"
                        >{{ displayPhone }}</a
                    >
                </div>
                <div v-if="displayEmail" class="body-3">
                    <span class="text-white">{{ tt('Email') }}: </span>
                    <a
                        :href="'mailto:' + displayEmail"
                        class="text-white lg:hover:text-green-default lg:duration-150"
                        >{{ displayEmail }}</a
                    >
                </div>
            </div>
        </div>
    </div>
</template>

<script>
export default {
    computed: {
        displayPhone() {
            const g = this.$page?.props?.global || {}
            return g.general_phone || g.phone || g.hotline || ''
        },
        cleanPhone() {
            return String(this.displayPhone || '').replace(/[^\d+]/g, '')
        },
        displayEmail() {
            const g = this.$page?.props?.global || {}
            return g.general_email || g.email || ''
        },
    },
}
</script>
