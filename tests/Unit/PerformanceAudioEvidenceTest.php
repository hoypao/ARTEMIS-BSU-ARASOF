<?php

namespace Tests\Unit;

use App\Services\PerformanceAudioEvidence;
use Tests\TestCase;

class PerformanceAudioEvidenceTest extends TestCase
{
    public function test_controlled_solo_entrance_and_pitch_are_measured_from_the_recording(): void
    {
        // Known waveform: A4 begins 100 ms after the assigned 1 second entrance.
        $pcm = '';
        for ($i = 0; $i < 24000; $i++) {
            $sample = $i >= 8800 && $i < 20000 ? round(12000 * sin(2*pi()*440*$i/8000)) : 0;
            $pcm .= pack('v',(int)$sample);
        }
        $file = tempnam(sys_get_temp_dir(),'artemis-audio-');
        try {
            file_put_contents($file,'RIFF'.pack('V',36+strlen($pcm)).'WAVEfmt '.pack('VvvVVvv',16,1,1,8000,16000,2,16).'data'.pack('V',strlen($pcm)).$pcm);
            $review = app(PerformanceAudioEvidence::class)->inspect($file,3,"00:01 entry instrumental part\n00:02 note A4\n00:00 note A4");
            $this->assertSame('Audio available',$review['status']);
            $this->assertSame(100,$review['cueChecks'][0]['offsetMs']);
            $this->assertEqualsWithDelta(440,$review['pitchChecks'][0]['frequencyHz'],2);
            $this->assertNull($review['pitchChecks'][1]['frequencyHz']);
        } finally {
            unlink($file);
        }
    }
}
