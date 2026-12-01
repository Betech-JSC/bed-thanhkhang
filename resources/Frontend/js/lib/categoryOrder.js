/**
 * Stable childful-first ordering for product subcategories:
 * places items with `children.length > 0` first while preserving
 * CMS relative order within childful groups and within leaf groups.
 *
 * Example under "Linh kiện thang cuốn":
 *   CMS raw:  [Tay vịn thang cuốn, Xích thang cuốn (has children), Bánh xe thang cuốn]
 *   Ordered:  [Xích thang cuốn, Tay vịn thang cuốn, Bánh xe thang cuốn]
 */
export function sortSubcategoriesChildfulFirst(items) {
    if (!Array.isArray(items) || items.length <= 1) {
        return Array.isArray(items) ? [...items] : []
    }
    const hasChildren = (node) => Array.isArray(node?.children) && node.children.length > 0
    return [...items].sort((a, b) => Number(hasChildren(b)) - Number(hasChildren(a)))
}
