export function prependEvents(previousEvents, newEvents) {
    return [...newEvents].reverse().concat(previousEvents).slice(0, 50);
}
