// On/off schedules: stored as UTC ISO strings, edited in the admin's local time.

const pad = (n) => String(n).padStart(2, '0');

/** ISO → value for <input type="datetime-local"> (local time). */
export const toLocal = (iso) => {
  if (!iso) return '';
  const d = new Date(iso);
  if (Number.isNaN(d.getTime())) return '';
  return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}T${pad(d.getHours())}:${pad(d.getMinutes())}`;
};

/** datetime-local value → ISO (UTC), or null when empty. */
export const toIso = (local) => {
  if (!local) return null;
  const d = new Date(local);
  return Number.isNaN(d.getTime()) ? null : d.toISOString();
};

const fmt = (iso) => new Date(iso).toLocaleString('bn-BD', { day: 'numeric', month: 'short', hour: 'numeric', minute: '2-digit' });

/** { text, chip, live } for a start/end pair. */
export const scheduleStatus = (start, end, now = new Date()) => {
  const s = start ? new Date(start) : null;
  const e = end ? new Date(end) : null;
  if (!s && !e) return { text: 'সবসময়', chip: 'bg-slate-100 text-slate-600', live: true };
  if (s && now < s) return { text: `শুরু হবে ${fmt(start)}`, chip: 'bg-sky-50 text-sky-700', live: false };
  if (e && now >= e) return { text: `শেষ হয়েছে ${fmt(end)}`, chip: 'bg-stone-100 text-stone-600', live: false };
  return { text: e ? `চলছে · শেষ ${fmt(end)}` : 'চলছে', chip: 'bg-emerald-50 text-emerald-700', live: true };
};
