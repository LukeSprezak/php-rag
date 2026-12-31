import { describe, expect, it } from 'vitest';
import { type AnswerEvent, readEvents, uuidV7 } from './api';

const read = async (chunks: Uint8Array[]): Promise<AnswerEvent[]> => {
  const events: AnswerEvent[] = [];
  const body = new ReadableStream<Uint8Array>({
    start(controller) {
      chunks.forEach((chunk) => controller.enqueue(chunk));
      controller.close();
    },
  });

  for await (const event of readEvents(body)) events.push(event);

  return events;
};

describe('readEvents', () => {
  const bytes = new TextEncoder().encode('event: delta\ndata: {"text":"żółć"}\n\nevent: done\ndata: []\n\n');
  const expected = [
    { type: 'delta', data: { text: 'żółć' } },
    { type: 'done', data: [] },
  ];

  it('reads several events from one chunk', async () => {
    expect(await read([bytes])).toEqual(expected);
  });

  it('joins events and letters split between chunks', async () => {
    expect(await read([...bytes].map((byte) => Uint8Array.of(byte)))).toEqual(expected);
  });
});

describe('uuidV7', () => {
  it('returns a version 7 UUID', () => {
    expect(uuidV7()).toMatch(/^[0-9a-f]{8}-[0-9a-f]{4}-7[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/);
  });
});
