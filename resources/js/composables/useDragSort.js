import { ref } from 'vue';

/**
 * Drag-and-drop reordering for a list (mouse; the ↑ ↓ buttons stay for
 * keyboard and touch users).
 *
 *   const drag = useDragSort((from, to) => moveItem(from, to));
 *   <li v-for="(x, i) in list" v-bind="drag.item(i)" :class="drag.classes(i)">
 *
 * Only starts when the press began on an element marked [data-drag-handle]
 * (or anywhere, if handle: false), so text fields inside rows stay usable.
 */
export function useDragSort(onMove, { handle = true } = {}) {
  const from = ref(-1);
  const over = ref(-1);
  let pressedOnHandle = false;

  const item = (i) => ({
    draggable: 'true',
    onMousedown: (e) => { pressedOnHandle = !handle || !!e.target.closest('[data-drag-handle]'); },
    onDragstart: (e) => {
      if (!pressedOnHandle || e.target.closest('input, textarea, select, [contenteditable]')) {
        e.preventDefault();
        return;
      }
      from.value = i;
      e.dataTransfer.effectAllowed = 'move';
      try { e.dataTransfer.setData('text/plain', String(i)); } catch { /* old browsers */ }
    },
    onDragover: (e) => {
      if (from.value < 0) return;
      e.preventDefault();
      e.dataTransfer.dropEffect = 'move';
      over.value = i;
    },
    onDrop: (e) => {
      if (from.value < 0) return;
      e.preventDefault();
      const f = from.value;
      from.value = -1;
      over.value = -1;
      if (f !== i) onMove(f, i);
    },
    onDragend: () => { from.value = -1; over.value = -1; },
  });

  const classes = (i) => ({
    'opacity-40': from.value === i,
    'ring-2 ring-admin-accent ring-offset-1': over.value === i && from.value !== i && from.value >= 0,
  });

  return { item, classes, dragging: from };
}

/** Move one entry of an array in place. */
export const moveInArray = (list, from, to) => {
  const [x] = list.splice(from, 1);
  list.splice(to, 0, x);
};
