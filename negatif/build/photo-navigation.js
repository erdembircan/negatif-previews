// negatif/src/photo-navigation/is-editable.ts
function isEditable(element) {
  if (element === null) {
    return false;
  }
  return element.isContentEditable === true || ["INPUT", "TEXTAREA", "SELECT"].includes(
    element.tagName.toUpperCase()
  );
}

// negatif/src/photo-navigation/key-action.ts
function keyAction(key, modifiers, editable) {
  if (editable || modifiers.alt || modifiers.ctrl || modifiers.meta || modifiers.shift) {
    return null;
  }
  switch (key) {
    case "ArrowRight":
      return "next";
    case "ArrowLeft":
      return "previous";
    case "Escape":
      return "back";
    default:
      return null;
  }
}

// negatif/src/photo-navigation/swipe-direction.ts
var MIN_DISTANCE = 48;
var MIN_RATIO = 1.5;
function swipeDirection(dx, dy) {
  const across = Math.abs(dx);
  if (across < MIN_DISTANCE || across < MIN_RATIO * Math.abs(dy)) {
    return null;
  }
  return dx < 0 ? "next" : "previous";
}

// negatif/src/photo-navigation.ts
function addressOf(root, selector) {
  const link = root.querySelector(
    `${selector} a[href]`
  );
  return link === null ? null : link.href;
}
function go(address) {
  if (address !== null) {
    window.location.assign(address);
  }
}
function makeZone(step, goTo) {
  const zone = document.createElement("button");
  zone.type = "button";
  zone.tabIndex = -1;
  zone.setAttribute("aria-hidden", "true");
  zone.className = `negatif-photo-zone negatif-photo-zone-${step}`;
  zone.addEventListener("click", () => goTo(step));
  return zone;
}
function init() {
  const root = document.querySelector(".negatif-photo");
  if (root === null) {
    return;
  }
  const addresses = {
    previous: addressOf(root, ".negatif-photo-previous"),
    next: addressOf(root, ".negatif-photo-next"),
    back: addressOf(root, ".negatif-photo-back")
  };
  if (addresses.previous === null && addresses.next === null) {
    return;
  }
  const step = (direction) => go(addresses[direction]);
  const stage = root.querySelector(".negatif-photo-stage");
  if (stage !== null) {
    stage.append(makeZone("previous", step), makeZone("next", step));
    let start = null;
    stage.addEventListener("pointerdown", (event) => {
      const { pointerType, clientX, clientY } = event;
      start = pointerType === "mouse" ? null : { x: clientX, y: clientY };
    });
    stage.addEventListener("pointerup", (event) => {
      const { clientX, clientY } = event;
      if (start !== null) {
        const direction = swipeDirection(
          clientX - start.x,
          clientY - start.y
        );
        if (direction !== null) {
          step(direction);
        }
      }
      start = null;
    });
    stage.addEventListener("pointercancel", () => {
      start = null;
    });
  }
  root.classList.add("has-navigation");
  document.addEventListener("keydown", (event) => {
    if (event.defaultPrevented) {
      return;
    }
    const focused = event.target;
    const action = keyAction(
      event.key,
      {
        alt: event.altKey,
        ctrl: event.ctrlKey,
        meta: event.metaKey,
        shift: event.shiftKey
      },
      isEditable(focused instanceof HTMLElement ? focused : null)
    );
    if (action === "back") {
      go(addresses.back);
    } else if (action !== null) {
      step(action);
    }
  });
}
init();
