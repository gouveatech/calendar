(() => {
  const root = document.querySelector('[data-gt-calendar]');
  const result = document.createElement('output');
  result.id = 'calendar-browser-result';
  const controls = [...document.querySelectorAll('.gt-calendar__control, .gt-calendar__view, .gt-calendar__filter select')];
  const undersized = controls.filter((control) => {
    const box = control.getBoundingClientRect();
    return box.width < 44 || box.height < 44;
  });
  const inlineCode = [...document.querySelectorAll('[style], [onclick], [onload], [onerror]')];
  const checks = {
    cssLoaded: [...document.styleSheets].some((sheet) => sheet.href?.endsWith('/resources/calendar.css')),
    framePresent: root !== null,
    noHorizontalOverflow: document.documentElement.scrollWidth <= window.innerWidth + 1,
    nativeTargetsAtLeast44px: undersized.length === 0,
    noInlineStylesOrHandlers: inlineCode.length === 0,
    hasNativeNavigation: Boolean(root?.querySelector('a[href]')),
    hasNativeFilterForm: Boolean(root?.querySelector('form[method="get"]')),
  };
  result.dataset.browserStatus = Object.values(checks).every(Boolean) ? 'pass' : 'fail';
  result.textContent = JSON.stringify(checks);
  document.body.append(result);
})();
