import type { InteractionResponse, InteractionType } from '../types/api';
import { apiRequest } from './client';

export function createInteraction(
  postId: number,
  type: InteractionType,
): Promise<InteractionResponse> {
  return apiRequest<InteractionResponse>('/interactions', {
    method: 'POST',
    body: JSON.stringify({
      post_id: postId,
      type,
    }),
  });
}
