<template>
    <div
        v-if="normalizedTree.length > 0"
        class="w-full lg:w-[264px] bg-[#FAFAFA] flex flex-col select-none"
    >
        <!-- Mobile Drawer Header (< lg) -->
        <div
            v-if="showMobileHeader"
            class="flex items-center justify-between pb-3 mb-3 border-b border-[#CDD5DF] lg:hidden"
        >
            <h2 class="text-[18px] leading-[28px] font-bold text-[#00284B] uppercase font-sans">
                {{ tt('DANH MỤC SẢN PHẨM') }}
            </h2>
            <button
                type="button"
                @click="$emit('close')"
                class="w-11 h-11 -mr-2 inline-flex items-center justify-center rounded-[4px] text-[#364152] hover:text-[#00284B] hover:bg-[#EEF2F6] transition-colors cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-[#005EA4]"
                :aria-label="tt('Đóng bộ lọc')"
            >
                <span aria-hidden="true" class="text-[22px] leading-none font-normal">&times;</span>
            </button>
        </div>

        <!-- Section Heading (Figma 979:30396: 20px/32px Bold #00284B) -->
        <h2
            v-if="!showMobileHeader"
            class="text-[20px] leading-[32px] font-bold text-[#00284B] uppercase font-sans mb-3"
        >
            {{ tt('DANH MỤC SẢN PHẨM') }}
        </h2>

        <!-- 3-Tier Category Tree Accordion (L0 -> L1 -> L2 from props.categories) -->
        <div v-if="normalizedTree.length > 0" class="w-full flex flex-col">
            <div
                v-for="root in normalizedTree"
                :key="root.id"
                class="w-full flex flex-col"
            >
                <!-- L0 Root Row (Figma 979:30397 / 979:30434 / 979:30437) -->
                <button
                    type="button"
                    @click="handleRootClick(root)"
                    :role="root.children.length === 0 ? 'checkbox' : undefined"
                    :aria-checked="
                        root.children.length === 0
                            ? isIdSelected(root.id)
                                ? 'true'
                                : 'false'
                            : undefined
                    "
                    :aria-expanded="root.children.length > 0 ? isRootExpanded(root.id) : undefined"
                    :class="[
                        'w-full min-h-[51px] py-[12px] border-b border-[#CDD5DF] flex text-left cursor-pointer transition-colors group focus:outline-none focus-visible:ring-2 focus-visible:ring-[#005EA4]',
                        root.children.length > 0
                            ? 'items-center justify-between gap-4'
                            : 'items-start justify-start gap-2',
                    ]"
                >
                    <span
                        v-if="root.children.length === 0"
                        class="w-[14px] h-[14px] mt-[6px] rounded-[2px] shrink-0 flex items-center justify-center transition-colors"
                        :class="
                            isIdSelected(root.id)
                                ? ''
                                : 'border border-[#9AA4B2] bg-transparent group-hover:border-[#005EA4]'
                        "
                    >
                        <img
                            v-if="isIdSelected(root.id)"
                            src="/assets/figma/san-pham/filter-checkbox-checked.svg"
                            alt=""
                            aria-hidden="true"
                            width="14"
                            height="14"
                            class="w-[14px] h-[14px]"
                        />
                    </span>

                    <span
                        class="text-[16px] leading-[26px] font-bold font-sans transition-colors"
                        :class="
                            isRootActive(root)
                                ? 'text-[#005EA4]'
                                : 'text-[#364152] group-hover:text-[#00284B]'
                        "
                    >
                        {{ root.title }}
                    </span>

                    <svg
                        v-if="root.children.length > 0"
                        width="20"
                        height="20"
                        viewBox="0 0 20 20"
                        fill="none"
                        xmlns="http://www.w3.org/2000/svg"
                        aria-hidden="true"
                        class="w-5 h-5 shrink-0 transition-transform duration-200"
                        :class="{ 'rotate-90': isRootExpanded(root.id) }"
                    >
                        <path
                            d="M7.5 15L12.5 10L7.5 5"
                            stroke="#364152"
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        />
                    </svg>
                </button>

                <!-- L1 + L2 Expanded Panel (Figma 979:30400: bg #EEF2F6, padding 24px, gap 20px) -->
                <div
                    v-if="root.children.length > 0"
                    class="filter-accordion-grid"
                    :class="{ 'is-expanded': isRootExpanded(root.id) }"
                    :aria-hidden="!isRootExpanded(root.id)"
                >
                    <div class="overflow-hidden min-h-0">
                        <div class="w-full bg-[#EEF2F6] p-6 flex flex-col gap-5">
                            <template v-for="l1 in root.children" :key="l1.id">
                                <!-- L1 WITH L2 Children (e.g. "Xích thang cuốn", Figma 979:30405) -->
                                <div v-if="l1.children.length > 0" class="w-full flex flex-col gap-3">
                                    <div class="w-full flex items-start justify-between gap-2">
                                        <!-- Clickable Label + Group Checkbox -->
                                        <button
                                            type="button"
                                            role="checkbox"
                                            :aria-checked="
                                                getGroupState(l1) === 'checked'
                                                    ? 'true'
                                                    : getGroupState(l1) === 'indeterminate'
                                                    ? 'mixed'
                                                    : 'false'
                                            "
                                            :tabindex="isRootExpanded(root.id) ? 0 : -1"
                                            @click="toggleL1Group(l1)"
                                            class="flex-1 min-w-0 py-[11px] lg:py-0 flex items-start justify-start gap-2 text-left cursor-pointer group focus:outline-none focus-visible:ring-2 focus-visible:ring-[#005EA4] rounded-[2px]"
                                        >
                                            <span
                                                class="w-[14px] h-[14px] mt-[4px] rounded-[2px] shrink-0 flex items-center justify-center transition-colors"
                                                :class="
                                                    getGroupState(l1) === 'checked'
                                                        ? ''
                                                        : getGroupState(l1) === 'indeterminate'
                                                        ? 'bg-[#005EA4]'
                                                        : 'border border-[#9AA4B2] bg-transparent group-hover:border-[#005EA4]'
                                                "
                                            >
                                                <img
                                                    v-if="getGroupState(l1) === 'checked'"
                                                    src="/assets/figma/san-pham/filter-checkbox-checked.svg"
                                                    alt=""
                                                    aria-hidden="true"
                                                    width="14"
                                                    height="14"
                                                    class="w-[14px] h-[14px]"
                                                />
                                                <span
                                                    v-else-if="getGroupState(l1) === 'indeterminate'"
                                                    class="w-2 h-[2px] bg-[#FAFAFA] rounded-[1px]"
                                                    aria-hidden="true"
                                                />
                                            </span>

                                            <span
                                                class="text-[14px] leading-[22px] font-sans transition-colors break-words"
                                                :class="
                                                    getGroupState(l1) !== 'unchecked'
                                                        ? 'font-medium text-[#00284B]'
                                                        : 'font-normal text-[#364152] group-hover:text-[#00284B]'
                                                "
                                            >
                                                {{ l1.title }}
                                            </span>
                                        </button>

                                        <!-- Expand / Collapse L2 Toggle Button (Figma 979:30410) -->
                                        <button
                                            type="button"
                                            :tabindex="isRootExpanded(root.id) ? 0 : -1"
                                            @click.stop="toggleL1Expand(l1.id)"
                                            class="w-11 h-11 lg:w-5 lg:h-5 lg:mt-[1px] flex items-center justify-center shrink-0 cursor-pointer rounded-[2px] hover:bg-[#E3E8EF] transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-[#005EA4]"
                                            :aria-expanded="isL1Expanded(l1.id)"
                                            :aria-label="tt('Mở rộng danh mục con')"
                                        >
                                            <svg
                                                width="20"
                                                height="20"
                                                viewBox="0 0 20 20"
                                                fill="none"
                                                xmlns="http://www.w3.org/2000/svg"
                                                aria-hidden="true"
                                                class="w-5 h-5 shrink-0 transition-transform duration-200"
                                                :class="{ 'rotate-90': isL1Expanded(l1.id) }"
                                            >
                                                <path
                                                    d="M7.5 15L12.5 10L7.5 5"
                                                    stroke="#364152"
                                                    stroke-width="1"
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                />
                                            </svg>
                                        </button>
                                    </div>

                                    <!-- L2 Leaf Items List (Figma 979:30411: px-[20px], gap-3) -->
                                    <div
                                        class="filter-accordion-grid"
                                        :class="{ 'is-expanded': isL1Expanded(l1.id) }"
                                        :aria-hidden="!isRootExpanded(root.id) || !isL1Expanded(l1.id)"
                                    >
                                        <div class="overflow-hidden min-h-0">
                                            <div class="w-full px-5 flex flex-col gap-3">
                                                <button
                                                    v-for="l2 in l1.children"
                                                    :key="l2.id"
                                                    type="button"
                                                    role="checkbox"
                                                    :aria-checked="isIdSelected(l2.id) ? 'true' : 'false'"
                                                    :tabindex="isRootExpanded(root.id) && isL1Expanded(l1.id) ? 0 : -1"
                                                    @click="toggleId(l2.id)"
                                                    class="w-full py-[11px] lg:py-0 flex items-start justify-start gap-2 text-left cursor-pointer group focus:outline-none focus-visible:ring-2 focus-visible:ring-[#005EA4] rounded-[2px]"
                                                >
                                                    <span
                                                        class="w-[14px] h-[14px] mt-[4px] rounded-[2px] shrink-0 flex items-center justify-center transition-colors"
                                                        :class="
                                                            isIdSelected(l2.id)
                                                                ? ''
                                                                : 'border border-[#9AA4B2] bg-transparent group-hover:border-[#005EA4]'
                                                        "
                                                    >
                                                        <img
                                                            v-if="isIdSelected(l2.id)"
                                                            src="/assets/figma/san-pham/filter-checkbox-checked.svg"
                                                            alt=""
                                                            aria-hidden="true"
                                                            width="14"
                                                            height="14"
                                                            class="w-[14px] h-[14px]"
                                                        />
                                                    </span>

                                                    <span
                                                        class="text-[14px] leading-[22px] font-sans transition-colors break-words"
                                                        :class="
                                                            isIdSelected(l2.id)
                                                                ? 'font-medium text-[#00284B]'
                                                                : 'font-normal text-[#364152] group-hover:text-[#00284B]'
                                                        "
                                                    >
                                                        {{ l2.title }}
                                                    </span>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- L1 WITHOUT L2 Children (Leaf at L1, Figma 979:30401 / 979:30430) -->
                                <button
                                    v-else
                                    type="button"
                                    role="checkbox"
                                    :aria-checked="isIdSelected(l1.id) ? 'true' : 'false'"
                                    :tabindex="isRootExpanded(root.id) ? 0 : -1"
                                    @click="toggleId(l1.id)"
                                    class="w-full py-[11px] lg:py-0 flex items-start justify-start gap-2 text-left cursor-pointer group focus:outline-none focus-visible:ring-2 focus-visible:ring-[#005EA4] rounded-[2px]"
                                >
                                    <span
                                        class="w-[14px] h-[14px] mt-[4px] rounded-[2px] shrink-0 flex items-center justify-center transition-colors"
                                        :class="
                                            isIdSelected(l1.id)
                                                ? ''
                                                : 'border border-[#9AA4B2] bg-transparent group-hover:border-[#005EA4]'
                                        "
                                    >
                                        <img
                                            v-if="isIdSelected(l1.id)"
                                            src="/assets/figma/san-pham/filter-checkbox-checked.svg"
                                            alt=""
                                            aria-hidden="true"
                                            width="14"
                                            height="14"
                                            class="w-[14px] h-[14px]"
                                        />
                                    </span>

                                    <span
                                        class="text-[14px] leading-[22px] font-sans transition-colors break-words"
                                        :class="
                                            isIdSelected(l1.id)
                                                ? 'font-medium text-[#00284B]'
                                                : 'font-normal text-[#364152] group-hover:text-[#00284B]'
                                        "
                                    >
                                        {{ l1.title }}
                                    </span>
                                </button>
                            </template>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'

const ACCORDION_STORAGE_PREFIX = 'tk_product_filter_accordion:'

const props = defineProps({
    categories: {
        type: Array,
        default: () => [],
    },
    selectedIds: {
        type: Array,
        default: () => [],
    },
    showMobileHeader: {
        type: Boolean,
        default: false,
    },
    restoreOnReload: {
        type: Boolean,
        default: null,
    },
    syncedAccordion: {
        type: Object,
        default: null,
    },
})

const emit = defineEmits(['update:selectedIds', 'close', 'accordion-change'])

function getRawChildren(node) {
    if (!node || typeof node !== 'object') return []
    if (Array.isArray(node.children) && node.children.length > 0) return node.children
    if (Array.isArray(node.nodes) && node.nodes.length > 0) return node.nodes
    if (Array.isArray(node.subcategories) && node.subcategories.length > 0) return node.subcategories
    return []
}

function normalizeNode(node, level = 0) {
    if (!node || typeof node !== 'object') return null
    const id = node.id
    const title = String(node.title || node.name || '').trim()
    if (!id || !title) return null

    const rawChildren = getRawChildren(node)
    const children = rawChildren
        .map((child) => normalizeNode(child, level + 1))
        .filter(Boolean)

    return {
        id: Number.isNaN(Number(id)) ? String(id) : Number(id),
        slug: String(node.slug || id),
        title,
        children,
    }
}

const normalizedTree = computed(() => {
    if (!Array.isArray(props.categories)) return []
    return props.categories.map((rawRoot) => normalizeNode(rawRoot, 0)).filter(Boolean)
})

const selectedSet = computed(
    () => new Set((Array.isArray(props.selectedIds) ? props.selectedIds : []).map((id) => String(id)))
)

const expandedRootIds = ref([])
const expandedL1Ids = ref([])
const hasUserToggled = ref(false)
const isMounted = ref(false)

function arraysEqual(a, b) {
    if (a.length !== b.length) return false
    for (let i = 0; i < a.length; i += 1) {
        if (String(a[i]) !== String(b[i])) return false
    }
    return true
}

function getAccordionStorageKey() {
    if (typeof window === 'undefined' || !window.location) return ''
    return `${ACCORDION_STORAGE_PREFIX}${window.location.pathname}${window.location.search}`
}

function detectReloadForCurrentUrl() {
    if (typeof window === 'undefined' || typeof performance === 'undefined') return false
    try {
        const entries =
            typeof performance.getEntriesByType === 'function'
                ? performance.getEntriesByType('navigation')
                : null
        const navEntry = Array.isArray(entries) && entries.length > 0 ? entries[0] : null
        if (navEntry) {
            if (navEntry.type !== 'reload') return false
            if (typeof navEntry.name === 'string' && navEntry.name) {
                try {
                    const entryUrl = new URL(navEntry.name)
                    return (
                        `${entryUrl.pathname}${entryUrl.search}` ===
                        `${window.location.pathname}${window.location.search}`
                    )
                } catch (e) {
                    return true
                }
            }
            return true
        }
        if (performance.navigation && performance.navigation.type === 1) {
            return true
        }
    } catch (e) {
        return false
    }
    return false
}

function getValidAccordionIdSets() {
    const validRoots = new Set()
    const validL1s = new Set()
    for (const root of normalizedTree.value) {
        validRoots.add(String(root.id))
        for (const l1 of root.children || []) {
            validL1s.add(String(l1.id))
        }
    }
    return { validRoots, validL1s }
}

function filterValidIds(ids, validSet) {
    if (!Array.isArray(ids)) return []
    const unique = new Set()
    ids.forEach((id) => {
        const key = String(id)
        if (validSet.size === 0 || validSet.has(key)) {
            unique.add(key)
        }
    })
    return Array.from(unique)
}

function persistAccordionState() {
    if (typeof window === 'undefined' || typeof window.sessionStorage === 'undefined') return
    const key = getAccordionStorageKey()
    if (!key) return
    try {
        window.sessionStorage.setItem(
            key,
            JSON.stringify({
                expandedRootIds: expandedRootIds.value.map(String),
                expandedL1Ids: expandedL1Ids.value.map(String),
            })
        )
    } catch (e) {
        // Ignore sessionStorage quota or privacy restriction errors
    }
}

function readSavedAccordionState() {
    if (typeof window === 'undefined' || typeof window.sessionStorage === 'undefined') return null
    const key = getAccordionStorageKey()
    if (!key) return null
    try {
        const raw = window.sessionStorage.getItem(key)
        if (!raw) return null
        const parsed = JSON.parse(raw)
        if (
            !parsed ||
            typeof parsed !== 'object' ||
            !Array.isArray(parsed.expandedRootIds) ||
            !Array.isArray(parsed.expandedL1Ids)
        ) {
            return null
        }
        const { validRoots, validL1s } = getValidAccordionIdSets()
        return {
            expandedRootIds: filterValidIds(parsed.expandedRootIds, validRoots),
            expandedL1Ids: filterValidIds(parsed.expandedL1Ids, validL1s),
        }
    } catch (e) {
        return null
    }
}

function clearSavedAccordionState() {
    if (typeof window === 'undefined' || typeof window.sessionStorage === 'undefined') return
    const key = getAccordionStorageKey()
    if (!key) return
    try {
        window.sessionStorage.removeItem(key)
    } catch (e) {
        // Ignore sessionStorage errors
    }
}

function emitAccordionChange() {
    emit('accordion-change', {
        expandedRootIds: expandedRootIds.value.map(String),
        expandedL1Ids: expandedL1Ids.value.map(String),
    })
}

function applySyncedAccordion(state) {
    if (
        !state ||
        typeof state !== 'object' ||
        !Array.isArray(state.expandedRootIds) ||
        !Array.isArray(state.expandedL1Ids)
    ) {
        return false
    }
    const { validRoots, validL1s } = getValidAccordionIdSets()
    const nextRoots = filterValidIds(state.expandedRootIds, validRoots)
    const nextL1s = filterValidIds(state.expandedL1Ids, validL1s)
    const changed =
        !hasUserToggled.value ||
        !arraysEqual(nextRoots, expandedRootIds.value) ||
        !arraysEqual(nextL1s, expandedL1Ids.value)

    if (changed) {
        hasUserToggled.value = true
        expandedRootIds.value = nextRoots
        expandedL1Ids.value = nextL1s
    }
    return true
}

function handlePageUnload() {
    if (hasUserToggled.value) {
        persistAccordionState()
    }
}

function collectLeafIdsUnderNode(node) {
    if (!node) return []
    if (!node.children || node.children.length === 0) {
        return [node.id]
    }
    return node.children.flatMap((child) => collectLeafIdsUnderNode(child))
}

function syncDefaultExpansion() {
    const tree = normalizedTree.value
    if (!tree.length) return

    const nextRoots = new Set(hasUserToggled.value ? expandedRootIds.value.map(String) : [])
    const nextL1s = new Set(hasUserToggled.value ? expandedL1Ids.value.map(String) : [])

    // Auto-expand branches that contain any active selectedIds
    let foundSelectedBranch = false
    for (const root of tree) {
        const rootLeafIds = collectLeafIdsUnderNode(root).map(String)
        const rootSelfSelected = selectedSet.value.has(String(root.id))
        const hasSelectedDescendant =
            rootSelfSelected || rootLeafIds.some((id) => selectedSet.value.has(id))

        if (hasSelectedDescendant) {
            foundSelectedBranch = true
            nextRoots.add(String(root.id))
            for (const l1 of root.children) {
                const l1LeafIds = collectLeafIdsUnderNode(l1).map(String)
                if (
                    selectedSet.value.has(String(l1.id)) ||
                    l1LeafIds.some((id) => selectedSet.value.has(id))
                ) {
                    nextL1s.add(String(l1.id))
                }
            }
        }
    }

    // Default initial state matching Figma 979:30394: first root & its L1 groups expanded
    if (!hasUserToggled.value && !foundSelectedBranch) {
        const firstRoot = tree[0]
        if (firstRoot) {
            nextRoots.add(String(firstRoot.id))
            firstRoot.children.forEach((l1) => {
                if (l1.children.length > 0) {
                    nextL1s.add(String(l1.id))
                }
            })
        }
    }

    const nextRootsArr = Array.from(nextRoots)
    const nextL1sArr = Array.from(nextL1s)
    const changed =
        !arraysEqual(nextRootsArr, expandedRootIds.value) ||
        !arraysEqual(nextL1sArr, expandedL1Ids.value)

    expandedRootIds.value = nextRootsArr
    expandedL1Ids.value = nextL1sArr

    if (hasUserToggled.value && isMounted.value) {
        persistAccordionState()
        if (changed) {
            emitAccordionChange()
        }
    }
}

watch([normalizedTree, () => props.selectedIds], syncDefaultExpansion, {
    immediate: true,
    deep: true,
})

watch(
    () => props.syncedAccordion,
    (nextState) => {
        if (nextState) {
            applySyncedAccordion(nextState)
        }
    }
)

onMounted(() => {
    isMounted.value = true

    if (props.syncedAccordion) {
        applySyncedAccordion(props.syncedAccordion)
        syncDefaultExpansion()
    } else {
        const shouldRestore =
            props.restoreOnReload !== null ? props.restoreOnReload : detectReloadForCurrentUrl()

        if (shouldRestore) {
            const saved = readSavedAccordionState()
            if (saved) {
                hasUserToggled.value = true
                expandedRootIds.value = saved.expandedRootIds
                expandedL1Ids.value = saved.expandedL1Ids
                syncDefaultExpansion()
                emitAccordionChange()
            }
        } else if (!props.showMobileHeader) {
            clearSavedAccordionState()
        }
    }

    if (typeof window !== 'undefined') {
        window.addEventListener('beforeunload', handlePageUnload)
        window.addEventListener('pagehide', handlePageUnload)
    }
})

onBeforeUnmount(() => {
    if (typeof window !== 'undefined') {
        window.removeEventListener('beforeunload', handlePageUnload)
        window.removeEventListener('pagehide', handlePageUnload)
    }
})

function isRootExpanded(rootId) {
    return expandedRootIds.value.includes(String(rootId))
}

function isL1Expanded(l1Id) {
    return expandedL1Ids.value.includes(String(l1Id))
}

function isIdSelected(id) {
    return selectedSet.value.has(String(id))
}

function isRootActive(root) {
    if (isIdSelected(root.id)) return true
    const leafIds = collectLeafIdsUnderNode(root)
    return leafIds.some((id) => isIdSelected(id))
}

function getGroupState(l1) {
    const childIds = (l1.children || []).map((c) => c.id)
    if (childIds.length === 0) {
        return isIdSelected(l1.id) ? 'checked' : 'unchecked'
    }
    const selectedCount = childIds.filter((id) => isIdSelected(id)).length
    if (selectedCount === 0) return 'unchecked'
    if (selectedCount === childIds.length) return 'checked'
    return 'indeterminate'
}

function handleRootClick(root) {
    if (root.children.length === 0) {
        toggleId(root.id)
        return
    }
    hasUserToggled.value = true
    const key = String(root.id)
    const idx = expandedRootIds.value.indexOf(key)
    if (idx > -1) {
        expandedRootIds.value.splice(idx, 1)
    } else {
        expandedRootIds.value.push(key)
        // Auto-expand L1 groups inside newly opened root if none are open yet
        const anyL1Open = root.children.some((l1) => expandedL1Ids.value.includes(String(l1.id)))
        if (!anyL1Open) {
            root.children.forEach((l1) => {
                if (l1.children.length > 0) {
                    expandedL1Ids.value.push(String(l1.id))
                }
            })
        }
    }
    persistAccordionState()
    emitAccordionChange()
}

function toggleL1Expand(l1Id) {
    hasUserToggled.value = true
    const key = String(l1Id)
    const idx = expandedL1Ids.value.indexOf(key)
    if (idx > -1) {
        expandedL1Ids.value.splice(idx, 1)
    } else {
        expandedL1Ids.value.push(key)
    }
    persistAccordionState()
    emitAccordionChange()
}

function toggleId(id) {
    const targetKey = String(id)
    const current = [...(Array.isArray(props.selectedIds) ? props.selectedIds : [])]
    const idx = current.findIndex((item) => String(item) === targetKey)
    if (idx > -1) {
        current.splice(idx, 1)
    } else {
        current.push(id)
    }
    emit('update:selectedIds', current)
}

function toggleL1Group(l1) {
    const childIds = (l1.children || []).map((c) => c.id)
    if (childIds.length === 0) {
        toggleId(l1.id)
        return
    }

    const state = getGroupState(l1)
    const childKeySet = new Set(childIds.map(String))
    const current = [...(Array.isArray(props.selectedIds) ? props.selectedIds : [])]

    if (state === 'checked') {
        const next = current.filter((item) => !childKeySet.has(String(item)))
        emit('update:selectedIds', next)
    } else {
        const existingSet = new Set(current.map(String))
        const next = [...current]
        childIds.forEach((cid) => {
            if (!existingSet.has(String(cid))) {
                next.push(cid)
            }
        })
        emit('update:selectedIds', next)
    }
}
</script>

<style scoped>
.filter-accordion-grid {
    display: grid;
    grid-template-rows: 0fr;
    transition: grid-template-rows 260ms cubic-bezier(0.22, 1, 0.36, 1);
}

.filter-accordion-grid.is-expanded {
    grid-template-rows: 1fr;
}
</style>
