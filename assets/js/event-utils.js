(function () {
  const beijingDate = new Intl.DateTimeFormat("en", {
    timeZone: "Asia/Shanghai",
    year: "numeric",
    month: "2-digit",
    day: "2-digit",
  });
  const getBeijingToday = (now = new Date()) => {
    const parts = Object.fromEntries(beijingDate.formatToParts(now).map(({ type, value }) => [type, value]));
    return `${parts.year}-${parts.month}-${parts.day}`;
  };
  const getEventStatus = (event, today = getBeijingToday()) => (
    today < event.startDate ? "upcoming" : today <= event.endDate ? "current" : "past"
  );
  const getHomeEvents = (events, today = getBeijingToday()) => events
    .filter((event) => getEventStatus(event, today) !== "past")
    .sort((a, b) => a.startDate.localeCompare(b.startDate) || a.endDate.localeCompare(b.endDate) || a.id.localeCompare(b.id));
  const groupBrandEvents = (events, today = getBeijingToday()) => ({
    active: events
      .filter((event) => getEventStatus(event, today) !== "past")
      .sort((a, b) => b.startDate.localeCompare(a.startDate) || b.endDate.localeCompare(a.endDate) || a.id.localeCompare(b.id)),
    past: events
      .filter((event) => getEventStatus(event, today) === "past")
      .sort((a, b) => b.endDate.localeCompare(a.endDate) || b.startDate.localeCompare(a.startDate) || a.id.localeCompare(b.id)),
  });

  window.LUXUREAT_EVENT_UTILS = { getBeijingToday, getEventStatus, getHomeEvents, groupBrandEvents };
})();
