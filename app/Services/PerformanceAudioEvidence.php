<?php

namespace App\Services;

use Symfony\Component\Process\Process;

final class PerformanceAudioEvidence
{
    /** Detect audible attacks for replay. Accents can come from the accompaniment or the room. */
    public function inspect(string $path, float $duration, string $criteria = ''): array
    {
        $result = ['status' => 'Audio unavailable', 'attacks' => [], 'cueChecks' => [], 'analyzedSeconds' => 0];
        try {
            $binary = config('artemis.audition_intelligence.ffmpeg_path') ?: 'ffmpeg';
            $process = new Process([$binary, '-nostdin', '-v', 'error', '-i', $path, '-map', '0:a:0',
                '-t', '600', '-ac', '1', '-ar', '8000', '-f', 's16le', 'pipe:1']);
            $process->setTimeout(45)->run();
            if (!$process->isSuccessful()) return $result;
            $pcm = $process->getOutput();
        } catch (\Throwable) {
            return $result;
        }

        $levels = [];
        // A 20 ms block contains 160 signed 16-bit samples at 8 kHz.
        for ($offset = 0, $length = strlen($pcm); $offset + 320 <= $length; $offset += 320) {
            $energy = 0;
            foreach (unpack('v*', substr($pcm, $offset, 320)) as $sample) {
                if ($sample >= 32768) $sample -= 65536;
                $energy += $sample * $sample;
            }
            $levels[] = sqrt($energy / 160) / 32768;
        }
        if (!$levels) return $result;
        $result['analyzedSeconds'] = round(min($duration, count($levels) * .02), 2);
        $result['status'] = max($levels) < .003 ? 'Near-silent recording' : 'Audio available';
        if ($result['status'] !== 'Audio available') return $result;

        $allAttacks = [];
        $previous = 0;
        $last = -1;
        foreach ($levels as $i => $level) {
            $seconds = round($i * .02, 2);
            if ($level > max(.012, $previous * 2.5) && $seconds - $last >= .15) {
                $allAttacks[] = $seconds;
                $last = $seconds;
            }
            $previous = .7 * $previous + .3 * $level;
        }
        $result['attacks'] = array_slice($allAttacks, 0, 12);
        preg_match_all('/^\s*(\d{1,2}):([0-5]\d(?:\.\d{1,2})?)\s+entry\s+([^\r\n]{1,160})$/im', $criteria, $matches, PREG_SET_ORDER);
        foreach (array_slice($matches,0,12) as $cue) {
            $expected = (int) $cue[1] * 60 + (float) $cue[2];
            $closest = null;
            foreach ($allAttacks as $attack) {
                if (abs($attack - $expected) <= .5 && ($closest === null || abs($attack - $expected) < abs($closest - $expected))) $closest = $attack;
            }
            $result['cueChecks'][] = ['cue'=>trim($cue[3]), 'timestampSeconds'=>$expected, 'detectedSeconds'=>$closest,
                'offsetMs'=>$closest === null ? null : (int) round(1000 * ($closest - $expected))];
        }
        preg_match_all('/^\s*(\d{1,2}):([0-5]\d(?:\.\d{1,2})?)\s+note\s+([A-Ga-g])([#b]?)([2-6])\s*$/m', $criteria, $notes, PREG_SET_ORDER);
        foreach (array_slice($notes,0,12) as $note) {
            $time = (int) $note[1] * 60 + (float) $note[2];
            $name = strtoupper($note[3]).$note[4].$note[5];
            $semitone = ['C'=>0,'D'=>2,'E'=>4,'F'=>5,'G'=>7,'A'=>9,'B'=>11][strtoupper($note[3])];
            $midi = ((int) $note[5]+1)*12 + $semitone + ($note[4] === '#' ? 1 : ($note[4] === 'b' ? -1 : 0));
            $expected = 440 * 2 ** (($midi-69)/12);
            $frequency = $this->periodicFrequency(substr($pcm,(int) round($time*8000)*2,2560));
            $result['pitchChecks'][] = ['timestampSeconds'=>$time,'note'=>$name,'frequencyHz'=>$frequency,
                'differenceCents'=>$frequency ? (int)round(1200 * log($frequency/$expected,2)) : null];
        }
        return $result;
    }

    /** Estimate a single periodic tone in a 160 ms window using the normalized difference function. */
    private function periodicFrequency(string $window): ?float
    {
        if (strlen($window) !== 2560) return null;
        $samples = array_values(unpack('v*',$window));
        foreach ($samples as &$value) if ($value >= 32768) $value -= 65536;
        unset($value);
        if (max($samples)-min($samples) < 250) return null;
        $running = 0;
        $difference = [1.0];
        for ($lag=1; $lag<=145; $lag++) {
            $sum = 0;
            for ($i=0; $i<1024; $i++) $sum += ($samples[$i] - $samples[$i+$lag]) ** 2;
            $running += $sum;
            $difference[$lag] = $running > 0 ? $sum * $lag / $running : 1;
            if ($lag < 5 || $difference[$lag-1] >= .12 || $difference[$lag-1] >= $difference[$lag]) continue;
            $center = $lag-1;
            $curvature = $difference[$center-1] - 2*$difference[$center] + $difference[$center+1];
            $adjustment = $curvature > 0 ? .5*($difference[$center-1]-$difference[$center+1])/$curvature : 0;
            return round(8000/($center+$adjustment),1);
        }
        return null;
    }
}
