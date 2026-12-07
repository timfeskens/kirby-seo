import { h, resolveComponent } from "vue";

const namedSlots = new WeakMap();

// Adapt the shared render functions to Vue 3 vnode props and slots.
function renderNode(tag, options, children) {
  if (typeof options === "string" || Array.isArray(options)) {
    children = options;
    options = {};
  }
  const { attrs, props, domProps, on, slot, ...data } = options ?? {};
  const listeners = Object.fromEntries(Object.entries(on ?? {}).map(([event, handler]) => [
    `on${event[0].toUpperCase()}${event.slice(1)}`, handler,
  ]));
  const attributes = { ...attrs, ...props, ...domProps, ...data, ...listeners };

  if (tag.startsWith("k-")) {
    const slots = {};
    for (const child of Array.isArray(children) ? children : [children]) {
      (slots[namedSlots.get(child) ?? "default"] ??= []).push(child);
    }
    children = Object.fromEntries(Object.entries(slots).map(([name, nodes]) => [name, () => nodes]));
    tag = resolveComponent(tag);
  }

  const node = h(tag, attributes, children);
  if (slot) namedSlots.set(node, slot);
  return node;
}

function register(name, { fields = {}, components = {} }) {
  for (const component of [...Object.values(fields), ...Object.values(components)]) {
    if (component.render) {
      const render = component.render;
      component.render = function () { return render.call(this, renderNode); };
    }
    if (component.beforeDestroy) {
      component.beforeUnmount = component.beforeDestroy;
      delete component.beforeDestroy;
    }
  }
  if (fields["timfeskens-seo-select"]) {
    // Vue 3 inherits the native select renderer directly.
    delete fields["timfeskens-seo-select"].render;
    fields["timfeskens-seo-template"].emits = ["input"];
  }
  panel.plugin(name, { fields, components });
}
