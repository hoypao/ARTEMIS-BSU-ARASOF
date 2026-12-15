<?php

namespace App\Services;

/** Playback-checked wording for a previously scored video. The stored assessment stays intact. */
final class DanceObservationCorrections
{
    // The fingerprint covers the application, submitted file, and exact original observations.
    // A replacement video or a new analysis must use its own findings.
    private const REVIEWED_SNAPSHOT = 'a42f08072e7040a69c1be68dd3022dbf475a093cf4621d1556491ddc14adfe12';

    private const NOTES = [
        '5.638:coordination' => 'The arms come down together as one bent knee lifts and the other foot supports the body.',
        '5.638:stage_presence' => 'The dancer turns to the side and looks down briefly during the knee lift.',
        '5.975:timing' => 'The footwork here falls closer to the detected beat than the movement at 00:07.13.',
        '7.125:timing' => 'The dancer holds a crossed stance and lifts an arm between two detected beats.',
        '10.149:technique' => 'The dancer bends both knees into a wide stance, controls the descent and then rises.',
        '10.149:coordination' => 'Both hands lower toward the knees as the dancer settles into the wide stance.',
        '11.388:musicality' => 'The arms move down toward the waist close to a detected accent in the soundtrack.',
        '12.404:stage_presence' => 'The dancer dips their gaze during the forward step, then lifts their head toward the camera.',
        '13.663:musicality' => 'The hands stay raised and the feet remain close, with a subtler whole-body response to this accent.',
        '14.659:stage_presence' => 'One hand rises and the dancer looks down toward the side as the upper body tilts and the weight shifts.',
    ];

    public static function forDisplay(string $applicationCode, ?array $findings): ?array
    {
        $digest = $findings['submittedSha256'] ?? null;
        $observations = $findings['observations'] ?? null;
        if (!is_string($digest) || !is_array($observations)) {
            return $findings;
        }

        $original = [];
        foreach ($observations as $item) {
            if (!isset($item['timestampSeconds'], $item['criterion'], $item['evidence'])) {
                return $findings;
            }
            $original[] = [(string) $item['timestampSeconds'], $item['criterion'], $item['evidence']];
        }
        $snapshot = json_encode([$applicationCode, $digest, $original], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($snapshot === false || hash('sha256', $snapshot) !== self::REVIEWED_SNAPSHOT) {
            return $findings;
        }

        foreach ($observations as $index => $item) {
            $key = $item['timestampSeconds'].':'.$item['criterion'];
            if (isset(self::NOTES[$key])) {
                $observations[$index]['evidence'] = self::NOTES[$key];
            }
        }
        $findings['observations'] = $observations;

        return $findings;
    }
}
